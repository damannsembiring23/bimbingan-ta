<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar ketika sebuah aksi melanggar aturan bisnis (stok kurang, kuota penuh, dsb).
 * Pesannya ditulis untuk dibaca langsung oleh pengguna.
 */
class BusinessRuleException extends RuntimeException
{
}
