<?php

namespace Tests\Feature;

use App\Models\Thesis;
use App\Models\User;
use App\Support\Navigation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Semua halaman terbuka tanpa error untuk setiap akun contoh, dengan data contoh lengkap. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['kampus.demo' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_setiap_menu_terbuka_untuk_setiap_akun_contoh(): void
    {
        foreach (array_keys(config('kampus.quick_accounts')) as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user);
            foreach (Navigation::visibleFor($user) as $items) {
                foreach ($items as $item) {
                    $response = $this->followingRedirects()->get(route($item['route']));
                    $this->assertSame(200, $response->status(), "{$email} → {$item['route']}: ".($response->exception?->getMessage() ?? ''));
                }
            }
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_halaman_tugas_akhir_dan_dokumen(): void
    {
        foreach (['kaprodi.si@kampus.test', 'admin.ta@kampus.test', 'dosen@kampus.test'] as $email) {
            $user = User::where('email', $email)->first();
            $this->actingAs($user);
            foreach (Thesis::all()->filter(fn ($t) => $t->canView($user)) as $t) {
                $this->get(route('theses.show', $t))->assertOk();
                if ($t->approvedLogCount() > 0) {
                    $this->get(route('theses.card', $t))->assertOk();
                }
                foreach ($t->exams()->where('status', 'finished')->get() as $e) {
                    $this->get(route('exams.minutes', $e))->assertOk();
                }
            }
        }
        $this->actingAs(User::where('email', 'mahasiswa@kampus.test')->first())->get(route('theses.mine'))->assertRedirect();
    }

    public function test_kaprodi_hanya_melihat_prodinya(): void
    {
        $this->actingAs(User::where('email', 'kaprodi.si@kampus.test')->first())->get(route('head.titles'))
            ->assertOk()->assertSee('Analisis Sentimen')->assertDontSee('Optimasi Rute Pengiriman');
        $this->actingAs(User::where('email', 'admin.ta@kampus.test')->first())->get(route('head.titles'))->assertSee('Optimasi Rute Pengiriman');
    }

    public function test_website_publik(): void
    {
        $this->get('/')->assertOk()->assertSee('Alur tugas akhir');
        $this->get('/jadwal-ujian')->assertOk()->assertSee('Sistem Rekomendasi Destinasi');
        $this->get('/pengumuman')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee('jadwal-ujian');
    }
}
