@php
    $user = auth()->user();
@endphp
<x-layouts.app title="Profil & keamanan">
    <x-page-header title="Profil & keamanan" subtitle="Ganti kata sandi dan atur verifikasi dua langkah (2FA)." />

    @php
        $messages = [
            'password-updated' => 'Kata sandi berhasil diganti.',
            'two-factor-authentication-enabled' => 'Pindai kode QR di bawah, lalu masukkan kode 6 digit untuk mengaktifkan 2FA.',
            'two-factor-authentication-confirmed' => '2FA aktif. Simpan kode pemulihan di tempat yang aman.',
            'two-factor-authentication-disabled' => '2FA dinonaktifkan.',
            'recovery-codes-generated' => 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.',
        ];
    @endphp
    @if (session('status') && isset($messages[session('status')]))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $messages[session('status')] }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card card-body">
            <h3 class="mb-1 font-semibold">Akun</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Nama</dt><dd>{{ $user->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Email</dt><dd>{{ $user->email }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Peran</dt><dd>{{ $user->getRoleNames()->map(fn ($r) => \Illuminate\Support\Str::of($r)->replace('-', ' ')->title())->implode(', ') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Login terakhir</dt><dd>{{ $user->last_login_at?->format('d/m/Y H:i') ?? '-' }}</dd></div>
            </dl>

            <h3 class="mb-3 mt-8 font-semibold">Ganti kata sandi</h3>
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="label" for="current_password">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" class="input" autocomplete="current-password">
                    @error('current_password', 'updatePassword') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password">Kata sandi baru</label>
                    <input id="password" name="password" type="password" class="input" autocomplete="new-password">
                    @error('password', 'updatePassword') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password">
                </div>
                <button class="btn-primary" type="submit">Simpan kata sandi</button>
            </form>
        </div>

        <div class="card card-body">
            <h3 class="mb-1 font-semibold">Verifikasi dua langkah (2FA)</h3>
            <p class="text-sm text-slate-500">Setelah aktif, login memerlukan kode dari aplikasi seperti Google Authenticator atau Microsoft Authenticator.</p>

            @if (! $user->two_factor_secret)
                <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                    @csrf
                    <button class="btn-primary" type="submit">Aktifkan 2FA</button>
                </form>
            @elseif (! $user->two_factor_confirmed_at)
                <div class="mt-4 space-y-4">
                    <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-600">
                        <li>Di Microsoft/Google Authenticator pilih <strong>Tambah akun → Akun lain</strong>, lalu pindai kode QR ini.</li>
                        <li>Masukkan 6 digit yang sedang tampil di aplikasi, lalu klik <strong>Konfirmasi</strong>.</li>
                    </ol>
                    <div class="flex flex-wrap items-start gap-4">
                        <div class="inline-block rounded-lg border border-slate-200 bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                        <div class="space-y-3 text-sm">
                            <div>
                                <div class="text-slate-500">Tidak bisa memindai? Ketik kunci ini (jenis: berbasis waktu)</div>
                                <div class="mt-1 rounded-md bg-slate-100 px-2 py-1 font-mono tracking-wider">{{ trim(chunk_split(decrypt($user->two_factor_secret), 4, ' ')) }}</div>
                            </div>
                            <div x-data="{ t: {{ now()->getTimestamp() }} }" x-init="setInterval(() => t++, 1000)">
                                <div class="text-slate-500">Jam server (bandingkan dengan jam HP Anda)</div>
                                <div class="mt-1 font-mono text-base" x-text="new Date(t * 1000).toLocaleTimeString('id-ID')">{{ now()->format('H:i:s') }}</div>
                                <div class="mt-1 text-xs text-slate-500">Bila selisihnya lebih dari 1 menit, kode akan selalu ditolak. Sinkronkan jam laptop dan HP.</div>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div>
                            <label class="label" for="code">Kode 6 digit</label>
                            <input id="code" name="code" type="text" inputmode="numeric" class="input w-40 tracking-widest">
                        </div>
                        <button class="btn-primary" type="submit">Konfirmasi</button>
                    </form>
                    @error('code', 'confirmTwoFactorAuthentication') <p class="error">{{ $message }}</p> @enderror
                    <form method="POST" action="{{ route('two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-secondary btn-sm" type="submit">Batalkan</button>
                    </form>
                </div>
            @else
                <div class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">2FA aktif sejak {{ $user->two_factor_confirmed_at->format('d/m/Y H:i') }}.</div>
                <div class="mt-4">
                    <div class="mb-2 text-sm font-medium">Kode pemulihan</div>
                    <div class="grid grid-cols-2 gap-1 rounded-lg bg-slate-50 p-3 font-mono text-xs">
                        @foreach ($user->recoveryCodes() as $code)
                            <div>{{ $code }}</div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <button class="btn-secondary" type="submit">Buat ulang kode pemulihan</button>
                    </form>
                    <form method="POST" action="{{ route('two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-danger" type="submit">Nonaktifkan 2FA</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
