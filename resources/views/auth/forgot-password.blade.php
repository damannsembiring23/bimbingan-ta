<x-layouts.guest title="Lupa kata sandi">
    <h1 class="mb-1 text-lg font-semibold">Lupa kata sandi</h1>
    <p class="mb-5 text-sm text-slate-500">Kami akan mengirim tautan untuk membuat kata sandi baru ke email Anda.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full">Kirim tautan</button>
        <a href="{{ route('login') }}" class="block text-center text-sm text-indigo-700 hover:underline">Kembali ke halaman masuk</a>
    </form>
</x-layouts.guest>
