<?php

namespace App\Models\Concerns;

use App\Models\QrisPayment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasQrisPayments
{
    public function qrisPayments(): MorphMany
    {
        return $this->morphMany(QrisPayment::class, 'payable');
    }
}
