<?php

namespace Tests\Feature;

use App\Livewire\Admin\UserManager;
use App\Models\User;
use Livewire\Livewire;

/** Menu Administrasi → Pengguna: ubah nama sendiri, tambah pegawai, dan batasan akun sendiri. */
class UserManagerTest extends KampusTestCase
{
    public function test_admin_bisa_mengubah_nama_akunnya_sendiri(): void
    {
        $admin = $this->user('admin@kampus.test');

        Livewire::actingAs($admin)->test(UserManager::class)
            ->call('edit', $admin->id)
            ->set('form.name', 'Daman Sembiring')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Daman Sembiring', $admin->fresh()->name);
        $this->assertTrue($admin->fresh()->hasRole('super-admin'));
    }

    public function test_admin_bisa_menambah_pegawai_baru(): void
    {
        \Spatie\Permission\Models\Role::findOrCreate('staf', 'web');

        Livewire::actingAs($this->user('admin@kampus.test'))->test(UserManager::class)
            ->call('create')
            ->set('form.name', 'Rina Akademik')
            ->set('form.email', 'rina@kampussaya.ac.id')
            ->set('form.role', 'staf')
            ->set('form.password', 'Rahasia123')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'rina@kampussaya.ac.id')->firstOrFail();
        $this->assertTrue($user->hasRole('staf'));
        $this->assertTrue($user->is_active);
    }

    public function test_admin_tidak_bisa_menonaktifkan_akunnya_sendiri(): void
    {
        $admin = $this->user('admin@kampus.test');

        Livewire::actingAs($admin)->test(UserManager::class)
            ->call('edit', $admin->id)
            ->set('form.is_active', false)
            ->call('save')
            ->assertHasErrors('form.is_active');
    }
}
