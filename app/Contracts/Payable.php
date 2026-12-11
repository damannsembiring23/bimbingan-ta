<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Tagihan yang bisa dibayar dengan QRIS (formulir PMB, legalisir, UKT, dll).
 * Model pemakai juga memakai trait App\Models\Concerns\HasQrisPayments.
 */
interface Payable
{
    /** Awalan nomor order QRIS, mis. nomor tagihan. Harus unik per tagihan. */
    public function paymentReference(): string;

    /** Sisa yang harus dibayar (rupiah). 0 = lunas. */
    public function amountDue(): int;

    /**
     * Catat pembayaran yang masuk. Dipanggil di dalam transaksi database.
     * Lempar BusinessRuleException bila tagihan tidak bisa lagi dibayar.
     */
    public function recordPayment(int $amount, string $method, ?string $reference, ?int $userId): void;

    public function qrisPayments(): MorphMany;
}
