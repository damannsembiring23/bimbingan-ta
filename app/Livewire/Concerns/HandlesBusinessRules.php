<?php

namespace App\Livewire\Concerns;

use App\Exceptions\BusinessRuleException;

/**
 * Jalankan aksi bisnis dari komponen Livewire dan tampilkan hasilnya sebagai notifikasi.
 * Pelanggaran aturan (BusinessRuleException) ditampilkan sebagai pesan merah, bukan halaman error.
 */
trait HandlesBusinessRules
{
    /**
     * @template T
     *
     * @param  callable(): T  $action
     * @return T|null
     */
    protected function attempt(callable $action, ?string $successMessage = null): mixed
    {
        try {
            $result = $action();

            if ($successMessage) {
                $this->dispatch('notify', message: $successMessage);
            }

            return $result;
        } catch (BusinessRuleException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');

            return null;
        }
    }

    protected function authorizePermission(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
    }
}
