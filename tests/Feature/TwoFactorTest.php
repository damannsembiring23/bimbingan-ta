<?php

namespace Tests\Feature;

use PragmaRX\Google2FA\Google2FA;

/**
 * Alur 2FA lengkap: aktifkan, konfirmasi dengan kode dari aplikasi authenticator,
 * dan toleransi selisih jam HP hingga ±60 detik.
 */
class TwoFactorTest extends KampusTestCase
{
    public function test_aktifkan_dan_konfirmasi_2fa_dengan_kode_yang_benar(): void
    {
        $user = $this->user('admin@kampus.test');
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post('/user/two-factor-authentication')->assertRedirect();
        $secret = decrypt($user->fresh()->two_factor_secret);

        $this->get('/profil')->assertSee(trim(chunk_split($secret, 4, ' ')));

        // Kode dari HP yang jamnya terlambat 30 detik tetap diterima.
        $code = (new Google2FA)->oathTotp($secret, (new Google2FA)->getTimestamp() - 1);
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_kode_salah_ditolak(): void
    {
        $user = $this->user('admin@kampus.test');
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post('/user/two-factor-authentication');
        $this->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }
}
