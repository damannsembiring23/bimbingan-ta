<?php

namespace App\Livewire\Concerns;

use App\Contracts\Payable;
use App\Enums\QrisStatus;
use App\Models\QrisPayment;
use App\Services\Payments\QrisPaymentService;
use App\Support\Format;
use App\Support\QrCode;

/**
 * Alur QRIS yang sama untuk semua layar pembayaran (petugas maupun pembayar mandiri).
 * Komponen pemakai menyediakan qrisBill() dan authorizeQris().
 */
trait ManagesQris
{
    /** QR yang sedang ditampilkan. */
    public ?int $qrisId = null;

    abstract protected function qrisBill(): ?Payable;

    abstract protected function authorizeQris(): void;

    /** Petugas yang tercatat menerima pembayaran. Layar bayar mandiri mengembalikan null. */
    protected function qrisRecordedBy(): ?int
    {
        return auth()->id();
    }

    /** Dipanggil setelah tagihan lunas (mis. cetak struk). */
    protected function afterQrisPaid(Payable $bill): void {}

    protected function resumePendingQris(): void
    {
        $this->qrisId = $this->qrisBill()?->qrisPayments()->where('status', QrisStatus::Pending->value)->latest('id')->value('id');
    }

    public function startQris(QrisPaymentService $qris): void
    {
        $this->authorizeQris();
        $bill = $this->qrisBill();
        abort_unless($bill, 404);

        $created = $this->attempt(fn () => $qris->start($bill, $this->qrisRecordedBy()));
        if ($created) {
            $this->qrisId = $created->id;
        }
    }

    /** Dipanggil otomatis tiap 3 detik selama QR menunggu pembayaran. */
    public function checkQris(QrisPaymentService $qris): void
    {
        $current = $this->currentQris();
        if (! $current) {
            return;
        }

        $current = $qris->refresh($current);
        if ($current->status === QrisStatus::Paid) {
            $this->dispatch('notify', message: 'Pembayaran QRIS '.Format::rupiah($current->amount).' diterima.');
            $bill = $current->payable()->first();
            if ($bill && $bill->amountDue() === 0) {
                $this->afterQrisPaid($bill);
            }
        }
    }

    public function simulateQris(QrisPaymentService $qris): void
    {
        $this->authorizeQris();
        $current = $this->currentQris();
        if ($current && $this->attempt(fn () => $qris->simulatePaid($current))) {
            $this->checkQris($qris);
        }
    }

    public function cancelQris(QrisPaymentService $qris): void
    {
        $this->authorizeQris();
        $this->cancelPendingQris($qris);
        $this->qrisId = null;
    }

    protected function cancelPendingQris(QrisPaymentService $qris): void
    {
        foreach ($this->qrisBill()?->qrisPayments()->where('status', QrisStatus::Pending->value)->get() ?? [] as $pending) {
            $qris->cancel($pending);
        }
    }

    protected function currentQris(): ?QrisPayment
    {
        return $this->qrisId ? QrisPayment::find($this->qrisId) : null;
    }

    /** Data untuk partial livewire.partials.qris-panel. */
    protected function qrisViewData(): array
    {
        $qris = $this->currentQris();

        return [
            'qris' => $qris,
            'qrSvg' => $qris && $qris->isPending() ? QrCode::svg($qris->qr_string, 240) : null,
            'gatewayMode' => config('payment.mode'),
        ];
    }
}
