<?php

namespace Tests\Feature;

/**
 * Pemeriksaan sebelum rilis: identitas, halaman error berbahasa Indonesia,
 * header keamanan, dan larangan pengindeksan mesin pencari.
 */
class ReleaseReadinessTest extends KampusTestCase
{
    public function test_halaman_login_menampilkan_identitas_dan_pengembang(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Dikembangkan oleh')
            ->assertSee(config('kampus.developer.name'));
    }

    public function test_daftar_akun_demo_bisa_disembunyikan(): void
    {
        config(['kampus.demo' => true]);
        $this->get('/login')->assertSee('Akses cepat per peran');

        config(['kampus.demo' => false]);
        $this->get('/login')->assertDontSee('Akses cepat per peran');
    }

    public function test_halaman_404_berbahasa_indonesia(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertDontSee('Not Found');
    }

    public function test_akses_tanpa_izin_menampilkan_halaman_403_indonesia(): void
    {
        $this->actingAs(\App\Models\User::factory()->create(['is_active' => true]))
            ->get('/admin/pengguna')
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_website_publik_boleh_diindeks_aplikasi_tidak(): void
    {
        $this->get('/')->assertSee('index, follow', false);
        $this->get('/login')->assertSee('noindex, nofollow', false);
    }

    public function test_robots_txt_menolak_semua_mesin_pencari(): void
    {
        $this->assertStringContainsString('Disallow: /', file_get_contents(public_path('robots.txt')));
    }

    public function test_peran_ditampilkan_dengan_nama_rapi(): void
    {
        $this->actingAs($this->user('admin@kampus.test'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee('Dikembangkan oleh');
    }
}
