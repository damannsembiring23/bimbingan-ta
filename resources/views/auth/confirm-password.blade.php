<x-layouts.guest title="Konfirmasi kata sandi">
    <h1 class="mb-1 text-lg font-semibold">Konfirmasi kata sandi</h1>
    <p class="mb-5 text-sm text-slate-500">Demi keamanan, masukkan kembali kata sandi Anda sebelum melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="label">Kata sandi</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="current-password" class="input">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full">Konfirmasi</button>
    </form>
</x-layouts.guest>
