<x-layouts.guest title="Verifikasi dua langkah">
    <div x-data="{ recovery: false }">
        <h1 class="mb-1 text-lg font-semibold">Verifikasi dua langkah</h1>
        <p class="mb-5 text-sm text-slate-500" x-show="! recovery">Masukkan 6 digit kode dari aplikasi autentikator Anda.</p>
        <p class="mb-5 text-sm text-slate-500" x-show="recovery" x-cloak>Masukkan salah satu kode pemulihan yang Anda simpan.</p>

        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf
            <div x-show="! recovery">
                <label for="code" class="label">Kode autentikator</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus class="input tracking-widest">
            </div>
            <div x-show="recovery" x-cloak>
                <label for="recovery_code" class="label">Kode pemulihan</label>
                <input id="recovery_code" name="recovery_code" type="text" autocomplete="one-time-code" class="input">
            </div>
            @error('code') <p class="error">{{ $message }}</p> @enderror
            @error('recovery_code') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="btn-primary w-full">Verifikasi</button>
            <button type="button" class="w-full text-sm text-indigo-700 hover:underline" @click="recovery = ! recovery">
                <span x-show="! recovery">Pakai kode pemulihan</span>
                <span x-show="recovery" x-cloak>Pakai kode autentikator</span>
            </button>
        </form>
    </div>
</x-layouts.guest>
