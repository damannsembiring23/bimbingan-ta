<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Instalasi bersih (KAMPUS_DEMO=false): hanya peran & izin, tanpa akun, prodi, atau data contoh, dan tidak ada kata "demo" di layar.
 */
class CleanInstallTest extends TestCase
{
    use RefreshDatabase;

    private const PROMPT = 'Kata sandi (minimal 8 karakter, huruf besar, huruf kecil, dan angka)';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['kampus.demo' => false]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_hanya_mengisi_peran_tanpa_data_contoh(): void
    {
        $this->assertSame(0, User::count());
        $this->assertSame(0, StudyProgram::count());
        $this->assertSame('', (string) Setting::valueOf('campus_address'));
        $this->assertTrue(\Spatie\Permission\Models\Role::where('name', 'super-admin')->exists());
    }

    public function test_website_publik_tetap_tampil_tanpa_data(): void
    {
        $this->get('/')->assertOk();
        $this->get('/pengumuman')->assertOk()->assertSee('Belum ada pengumuman');
    }

    public function test_perintah_kampus_admin_membuat_super_admin(): void
    {
        $this->artisan('kampus:admin', ['--name' => 'Kepala BAAK', '--email' => 'admin@kampussaya.ac.id'])
            ->expectsQuestion(self::PROMPT, 'Rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'Rahasia123')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'admin@kampussaya.ac.id')->firstOrFail()->hasRole('super-admin'));
    }

    public function test_kata_sandi_lemah_ditolak(): void
    {
        $this->artisan('kampus:admin', ['--name' => 'Kepala BAAK', '--email' => 'admin@kampussaya.ac.id'])
            ->expectsQuestion(self::PROMPT, 'password')
            ->expectsQuestion('Ulangi kata sandi', 'password')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_tidak_ada_kata_demo_di_layar(): void
    {
        $login = $this->get('/login')->assertOk()->getContent();
        $this->assertStringNotContainsStringIgnoringCase('demo', strip_tags($login));
        $this->assertStringNotContainsStringIgnoringCase('Akses cepat per peran', $login);

        $this->artisan('kampus:admin', ['--name' => 'Kepala BAAK', '--email' => 'admin@kampussaya.ac.id'])
            ->expectsQuestion(self::PROMPT, 'Rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'Rahasia123');

        $dashboard = $this->actingAs(User::firstOrFail())->get('/dashboard')->assertOk()
            ->assertSee('Lengkapi Profil Kampus')
            ->getContent();
        $this->assertStringNotContainsStringIgnoringCase('demo', strip_tags($dashboard));
    }
}
