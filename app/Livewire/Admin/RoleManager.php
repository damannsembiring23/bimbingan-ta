<?php

namespace App\Livewire\Admin;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Str;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleManager extends Component
{
    public ?int $roleId = null;

    /** @var array<int, string> */
    public array $selected = [];

    public string $newRole = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
        $first = Role::where('name', '!=', 'super-admin')->orderBy('name')->first();
        if ($first) {
            $this->selectRole($first->id);
        }
    }

    public function selectRole(int $id): void
    {
        $role = Role::findOrFail($id);
        $this->roleId = $role->id;
        $this->selected = $role->permissions->pluck('name')->all();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
        $role = Role::findOrFail($this->roleId);

        if ($role->name === 'super-admin') {
            $this->dispatch('notify', message: 'Peran super-admin selalu memiliki semua izin.', type: 'error');

            return;
        }

        $valid = Permission::whereIn('name', $this->selected)->pluck('name')->all();
        $role->syncPermissions($valid);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->dispatch('notify', message: "Izin peran {$role->name} disimpan.");
    }

    public function createRole(): void
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
        $this->validate(['newRole' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/', 'unique:roles,name']], [], ['newRole' => 'nama peran']);

        $role = Role::create(['name' => $this->newRole, 'guard_name' => 'web']);
        $this->newRole = '';
        $this->selectRole($role->id);
        $this->dispatch('notify', message: 'Peran baru dibuat. Centang izinnya lalu simpan.');
    }

    public function render()
    {
        $permissions = Permission::orderBy('name')->get()
            ->groupBy(fn (Permission $p) => Str::before($p->name, '.'));

        return view('livewire.admin.role-manager', [
            'roles' => Role::withCount('users')->orderBy('name')->get(),
            'permissions' => $permissions,
            'labels' => RolePermissionSeeder::permissions(),
            'current' => $this->roleId ? Role::find($this->roleId) : null,
        ])->layout('components.layouts.app')->title('Peran & Izin');
    }
}
