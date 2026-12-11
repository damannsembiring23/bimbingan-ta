<?php

namespace App\Services\Payments;

use App\Contracts\Payable;
use App\Enums\QrisStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\QrisPayment;
use Illuminate\Support\Facades\DB;

/**
 * Alur QRIS otomatis:
 *  1. Pengguna klik "Tampilkan QR" -> start(): QR dibuat untuk sisa tagihan (model apa pun yang Payable).
 *  2. Pembayar memindai -> gateway mengirim notifikasi (webhook) ATAU layar mengecek status tiap 3 detik.
 *  3. complete(): pembayaran dicatat lewat Payable::recordPayment() -> tagihan lunas -> bukti bayar tercetak.
 * complete() aman dipanggil berkali-kali (webhook + cek status) karena baris QR dikunci dan dicek ulang.
 */
class QrisPaymentService
{
    public function __construct(private MidtransQris $gateway) {}

    public function start(Payable $bill, ?int $userId = null): QrisPayment
    {
        $bill->refresh();
        $amount = $bill->amountDue();
        if ($amount <= 0) {
            throw new BusinessRuleException('Tidak ada sisa tagihan yang perlu dibayar.');
        }

        // Hanya satu QR aktif per tagihan: QR lama dibatalkan dulu.
        foreach ($bill->qrisPayments()->where('status', QrisStatus::Pending->value)->get() as $old) {
            $this->cancel($old);
        }

        $minutes = (int) config('payment.qris_expiry_minutes', 15);
        $orderId = $bill->paymentReference().'-Q'.($bill->qrisPayments()->count() + 1);
        $charge = $this->gateway->charge($orderId, $amount, $minutes);

        return $bill->qrisPayments()->create([
            'order_id' => $orderId,
            'amount' => $amount,
            'qr_string' => $charge['qr_string'],
            'qr_url' => $charge['qr_url'],
            'status' => QrisStatus::Pending,
            'mode' => $this->gateway->mode(),
            'gateway_transaction_id' => $charge['transaction_id'],
            'expires_at' => now()->addMinutes($minutes),
            'created_by' => $userId,
            'gateway_response' => $charge['raw'],
        ]);
    }

    /** Dipanggil layar kasir tiap beberapa detik: tanyakan status ke gateway bila masih menunggu. */
    public function refresh(QrisPayment $qris): QrisPayment
    {
        if (! $qris->isPending()) {
            return $qris;
        }

        if (! $this->gateway->isSimulation()) {
            $status = rescue(fn () => $this->gateway->status($qris->order_id), null, report: false);
            if ($status) {
                $this->applyGatewayStatus($qris, $status['status'], $status['transaction_id'], $status['gross_amount']);
                $qris->refresh();
            }
        }

        if ($qris->isPending() && $qris->expires_at->isPast()) {
            $qris->update(['status' => QrisStatus::Expired]);
        }

        return $qris->refresh();
    }

    /** Notifikasi (webhook) dari Midtrans. Mengembalikan false bila tanda tangan tidak sah. */
    public function handleNotification(array $payload): bool
    {
        if (! $this->gateway->validSignature($payload)) {
            return false;
        }

        $qris = QrisPayment::where('order_id', $payload['order_id'] ?? '')->first();
        if ($qris) {
            $this->applyGatewayStatus($qris, (string) ($payload['transaction_status'] ?? ''), $payload['transaction_id'] ?? null, $payload['gross_amount'] ?? null);
        }

        return true;
    }

    /** Hanya untuk mode simulasi: tombol "Simulasikan pembayaran berhasil". */
    public function simulatePaid(QrisPayment $qris): QrisPayment
    {
        if (! $this->gateway->isSimulation() || $qris->mode !== 'simulation') {
            throw new BusinessRuleException('Simulasi pembayaran hanya tersedia di mode simulasi.');
        }

        return $this->complete($qris, $qris->gateway_transaction_id);
    }

    public function cancel(QrisPayment $qris): void
    {
        if ($qris->isPending()) {
            $this->gateway->cancel($qris->order_id);
            $qris->update(['status' => QrisStatus::Cancelled]);
        }
    }

    private function applyGatewayStatus(QrisPayment $qris, string $status, ?string $transactionId, ?string $grossAmount): void
    {
        // Nominal dari gateway harus sama dengan nominal QR (mencegah notifikasi palsu/berubah).
        if ($grossAmount !== null && (int) round((float) $grossAmount) !== $qris->amount) {
            return;
        }

        match ($status) {
            'settlement', 'capture' => $this->complete($qris, $transactionId),
            'expire' => $qris->isPending() ? $qris->update(['status' => QrisStatus::Expired]) : null,
            'cancel' => $qris->isPending() ? $qris->update(['status' => QrisStatus::Cancelled]) : null,
            'deny', 'failure' => $qris->isPending() ? $qris->update(['status' => QrisStatus::Failed]) : null,
            default => null,
        };
    }

    private function complete(QrisPayment $qris, ?string $transactionId): QrisPayment
    {
        return DB::transaction(function () use ($qris, $transactionId) {
            $locked = QrisPayment::whereKey($qris->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === QrisStatus::Paid) {
                return $locked; // sudah dicatat (mis. webhook datang lebih dulu)
            }

            try {
                $payable = $locked->payable()->lockForUpdate()->firstOrFail();
                $payable->recordPayment($locked->amount, 'qris', $transactionId ?: $locked->order_id, $locked->created_by);
            } catch (BusinessRuleException $e) {
                // Uang sudah masuk tetapi tagihan sudah lunas/berubah. Ditandai gagal dengan catatan agar dana dikembalikan.
                $locked->update([
                    'status' => QrisStatus::Failed,
                    'gateway_response' => array_merge($locked->gateway_response ?? [], ['system_note' => 'Dana masuk tetapi tidak dicatat: '.$e->getMessage().' Lakukan refund.']),
                ]);

                return $locked;
            }

            $locked->update([
                'status' => QrisStatus::Paid,
                'paid_at' => now(),
                'gateway_transaction_id' => $transactionId ?: $locked->gateway_transaction_id,
            ]);

            return $locked;
        });
    }
}
