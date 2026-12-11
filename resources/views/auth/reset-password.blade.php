<x-layouts.guest title="Buat kata sandi baru">
    <h1 class="mb-5 text-lg font-semibold">Buat kata sandi baru</h1>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required class="input">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">Kata sandi baru</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>
        <button type="submit" class="btn-primary w-full">Simpan kata sandi</button>
    </form>
</x-layouts.guest>
