<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Livewire\Component;

class CampusSettings extends Component
{
    /** @var array<string, string|null> */
    public array $form = [];

    public const FIELDS = [
        'campus_name' => 'Nama perguruan tinggi',
        'campus_address' => 'Alamat',
        'campus_phone' => 'Telepon',
        'campus_email' => 'Email',
        'campus_license' => 'SK pendirian / izin operasional',
        'campus_rector' => 'Nama rektor (untuk tanda tangan transkrip)',
        'campus_hours' => 'Jam layanan akademik (tampil di website)',
        'campus_about' => 'Tentang kampus (tampil di website, 1–2 kalimat)',
        'campus_bank_name' => 'Bank untuk transfer UKT (mis. Bank BNI)',
        'campus_bank_account' => 'Nomor rekening',
        'campus_bank_holder' => 'Atas nama rekening',
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        foreach (array_keys(self::FIELDS) as $key) {
            $this->form[$key] = Setting::valueOf($key);
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        $this->validate([
            'form.campus_name' => ['required', 'string', 'max:150'],
            'form.campus_address' => ['required', 'string', 'max:255'],
            'form.campus_phone' => ['nullable', 'string', 'max:50'],
            'form.campus_email' => ['nullable', 'email', 'max:150'],
            'form.campus_license' => ['nullable', 'string', 'max:150'],
            'form.campus_rector' => ['nullable', 'string', 'max:150'],
            'form.campus_hours' => ['nullable', 'string', 'max:150'],
            'form.campus_about' => ['nullable', 'string', 'max:300'],
            'form.campus_bank_name' => ['nullable', 'string', 'max:60'],
            'form.campus_bank_account' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 .-]+$/'],
            'form.campus_bank_holder' => ['nullable', 'string', 'max:100'],
        ], [], collect(self::FIELDS)->mapWithKeys(fn ($label, $key) => ['form.'.$key => mb_strtolower($label)])->all());

        foreach (array_keys(self::FIELDS) as $key) {
            Setting::put($key, $this->form[$key] ?: null);
        }

        $this->dispatch('notify', message: 'Profil kampus disimpan. Kop dokumen, struk, dan website memakai data ini.');
    }

    public function render()
    {
        return view('livewire.admin.campus-settings', ['fields' => self::FIELDS])
            ->layout('components.layouts.app')->title('Profil Kampus');
    }
}
