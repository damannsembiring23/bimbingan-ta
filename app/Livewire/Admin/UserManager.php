<?php

namespace App\Livewire\Admin;

use App\Livewire\Core\ResourceManager;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserManager extends ResourceManager
{
    protected function model(): string
    {
        return User::class;
    }

    protected function heading(): string
    {
        return 'Pengguna';
    }

    protected function subheading(): ?string
    {
        return 'Satu pengguna memiliki satu peran. Pengguna nonaktif tidak bisa login dan langsung dikeluarkan dari sesinya.';
    }

    protected function permission(): string
    {
        return 'users.manage';
    }

    protected function relations(): array
    {
        return ['roles'];
    }

    protected function searchable(): array
    {
        return ['name', 'email'];
    }

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Nama'],
            'email' => ['label' => 'Email'],
            'role_label' => ['label' => 'Peran', 'sortable' => false],
            'last_login_at' => ['label' => 'Login terakhir'],
            'is_active' => ['label' => 'Status', 'format' => 'bool'],
        ];
    }

    protected function fields(): array
    {
        $passwordRules = $this->editingId === null
            ? ['required', Password::min(8)->letters()->numbers()]
            : ['nullable', Password::min(8)->letters()->numbers()];

        return [
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:150']],
            'email' => ['label' => 'Email', 'type' => 'email', 'rules' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)]],
            'role' => ['label' => 'Peran', 'type' => 'select', 'options' => Role::orderBy('name')->pluck('name', 'name')->all(), 'rules' => ['required', 'exists:roles,name']],
            'password' => ['label' => 'Kata sandi', 'type' => 'password', 'rules' => $passwordRules, 'hint' => $this->editingId === null ? 'Minimal 8 karakter, berisi huruf dan angka.' : 'Kosongkan bila tidak diganti.'],
            'identity_number' => ['label' => 'NIM / NIDN', 'rules' => ['nullable', 'string', 'max:30', Rule::unique('users', 'identity_number')->ignore($this->editingId)]],
            'study_program_id' => ['label' => 'Program studi', 'type' => 'select', 'options' => \App\Models\StudyProgram::orderBy('name')->get()->pluck('full_name', 'id')->all(), 'rules' => ['nullable', 'exists:study_programs,id'], 'hint' => 'Wajib untuk mahasiswa dan kaprodi.'],
            'is_active' => ['label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => ['boolean']],
        ];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        if ($key === 'role_label') {
            return $row->getRoleNames()->implode(', ') ?: '-';
        }

        if ($key === 'last_login_at') {
            return $row->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah';
        }

        return parent::cell($row, $key, $column);
    }

    public function edit(string|int $id): void
    {
        parent::edit($id);
        $user = User::findOrFail($id);
        $this->form['role'] = $user->getRoleNames()->first() ?? '';
        $this->form['password'] = '';
    }

    public function save(): void
    {
        $this->authorizeAccess();

        $rules = [];
        $attributes = [];
        foreach ($this->fields() as $key => $field) {
            $rules['form.'.$key] = $field['rules'] ?? ['nullable'];
            $attributes['form.'.$key] = mb_strtolower($field['label']);
        }
        $data = $this->validate($rules, [], $attributes)['form'];

        if ($this->editingId !== null && (int) $this->editingId === auth()->id()) {
            if (! $data['is_active']) {
                $this->addError('form.is_active', 'Anda tidak bisa menonaktifkan akun sendiri.');

                return;
            }
            if ($data['role'] !== 'super-admin' && auth()->user()->hasRole('super-admin')) {
                $this->addError('form.role', 'Anda tidak bisa mencabut peran Super Admin dari akun sendiri.');

                return;
            }
        }

        DB::transaction(function () use ($data) {
            $attributes = [
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'is_active' => (bool) $data['is_active'],
                'identity_number' => $data['identity_number'] ?: null,
                'study_program_id' => $data['study_program_id'] ?: null,
            ];

            if (filled($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $user = $this->editingId !== null
                ? tap(User::findOrFail($this->editingId))->update($attributes)
                : User::create($attributes);

            $user->syncRoles([$data['role']]);
        });

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('notify', message: 'Data pengguna disimpan.');
    }

    public function delete(string|int $id): void
    {
        if ((int) $id === auth()->id()) {
            $this->dispatch('notify', message: 'Anda tidak bisa menghapus akun sendiri.', type: 'error');

            return;
        }

        parent::delete($id);
    }
}
