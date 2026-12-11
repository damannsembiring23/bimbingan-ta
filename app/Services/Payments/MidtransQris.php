<?php

namespace App\Services\Payments;

use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Klien QRIS dinamis Midtrans (Core API v2) + mode simulasi tanpa internet.
 * Dokumentasi: https://docs.midtrans.com/docs/gopay-qris-pos-integration
 */
class MidtransQris
{
    public function mode(): string
    {
        return (string) config('payment.mode', 'simulation');
    }

    public function isSimulation(): bool
    {
        return $this->mode() === 'simulation';
    }

    /**
     * Buat QR baru untuk satu tagihan.
     *
     * @return array{qr_string: string, qr_url: ?string, transaction_id: ?string, raw: array}
     */
    public function charge(string $orderId, int $amount, int $expiryMinutes): array
    {
        if ($this->isSimulation()) {
            // QR tiruan: bisa dipindai tetapi tidak akan memotong saldo siapa pun.
            return [
                'qr_string' => "KAMPUS-SIMULASI|{$orderId}|{$amount}",
                'qr_url' => null,
                'transaction_id' => 'SIM-'.Str::upper(Str::random(10)),
                'raw' => ['mode' => 'simulation'],
            ];
        }

        $response = $this->http()->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
            'custom_expiry' => ['expiry_duration' => $expiryMinutes, 'unit' => 'minute'],
        ]);

        $json = $response->json() ?? [];
        if (! $response->successful() || ! in_array((string) ($json['status_code'] ?? ''), ['200', '201'], true) || empty($json['qr_string'])) {
            throw new BusinessRuleException('QRIS gagal dibuat oleh payment gateway: '.($json['status_message'] ?? 'tidak ada jawaban').'. Coba lagi atau pakai metode lain.');
        }

        $qrUrl = collect($json['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        return [
            'qr_string' => $json['qr_string'],
            'qr_url' => $qrUrl,
            'transaction_id' => $json['transaction_id'] ?? null,
            'raw' => $json,
        ];
    }

    /**
     * Status transaksi dari gateway: pending, settlement, expire, cancel, deny, failure.
     *
     * @return array{status: string, transaction_id: ?string, gross_amount: ?string, raw: array}
     */
    public function status(string $orderId): array
    {
        $json = $this->http()->get('/v2/'.urlencode($orderId).'/status')->json() ?? [];

        return [
            'status' => (string) ($json['transaction_status'] ?? 'pending'),
            'transaction_id' => $json['transaction_id'] ?? null,
            'gross_amount' => isset($json['gross_amount']) ? (string) $json['gross_amount'] : null,
            'raw' => $json,
        ];
    }

    /** Batalkan QR yang belum dibayar di sisi gateway (tidak wajib berhasil). */
    public function cancel(string $orderId): void
    {
        if (! $this->isSimulation()) {
            rescue(fn () => $this->http()->post('/v2/'.urlencode($orderId).'/cancel'), report: false);
        }
    }

    /** Tanda tangan notifikasi Midtrans: SHA512(order_id + status_code + gross_amount + server_key). */
    public function validSignature(array $payload): bool
    {
        $key = (string) config('payment.midtrans.server_key');
        if ($key === '' || empty($payload['signature_key'])) {
            return false;
        }

        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').$key);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    private function http()
    {
        $key = (string) config('payment.midtrans.server_key');
        if ($key === '') {
            throw new BusinessRuleException('MIDTRANS_SERVER_KEY belum diisi di .env. Isi kunci dari dashboard Midtrans, atau pakai PAYMENT_GATEWAY_MODE=simulation.');
        }

        $base = $this->mode() === 'production' ? config('payment.midtrans.production_url') : config('payment.midtrans.sandbox_url');

        return Http::baseUrl($base)
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('payment.midtrans.timeout', 20));
    }
}
