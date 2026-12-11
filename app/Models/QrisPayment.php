<?php

namespace App\Models;

use App\Enums\QrisStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Satu QR QRIS dinamis untuk satu tagihan (polimorfik), dibuat lewat payment gateway. */
class QrisPayment extends Model
{
    protected $fillable = [
        'payable_type', 'payable_id', 'order_id', 'amount', 'qr_string', 'qr_url', 'status', 'mode', 'gateway_transaction_id',
        'expires_at', 'paid_at', 'created_by', 'gateway_response',
    ];

    protected function casts(): array
    {
        return [
            'status' => QrisStatus::class,
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPending(): bool
    {
        return $this->status === QrisStatus::Pending;
    }

    public function secondsLeft(): int
    {
        return max(0, now()->diffInSeconds($this->expires_at, false));
    }
}
