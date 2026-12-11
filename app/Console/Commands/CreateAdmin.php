<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat akun super-admin pertama pada instalasi bersih.
 *   php artisan kampus:admin
 *   php artisan kampus:admin --name="Nama" --email=admin@kampus.ac.id   (kata sandi tetap ditanyakan)
 */
class CreateAdmin extends Command
{
    protected $signature = 'kampus:admin {--name= : Nama lengkap} {--email= : Email untuk login}';

    protected $description = 'Membuat akun administrator (super-admin) untuk login pertama';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama lengkap');
        $email = $this->option('email') ?: $this->ask('Email untuk login');
        $password = $this->secret('Kata sandi (minimal 8 karakter, huruf besar, huruf kecil, dan angka)');
        $confirmation = $this->secret('Ulangi kata sandi');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            ],
            [],
            ['name' => 'nama', 'email' => 'email', 'password' => 'kata sandi'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles(['super-admin']);

        $this->info("Akun administrator {$email} berhasil dibuat. Silakan login, lalu lengkapi Profil Kampus dan aktifkan 2FA.");

        return self::SUCCESS;
    }
}
