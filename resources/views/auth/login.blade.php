<x-layouts.guest title="Masuk">
    <h1 class="mb-1 text-lg font-semibold">Masuk ke {{ config('app.name') }}</h1>
    <p class="mb-5 text-sm text-slate-500">{{ config('kampus.login_hint') }}</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ show: false }" x-ref="loginForm">
        @csrf
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">Kata sandi</label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password" class="input pr-20">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                        x-text="show ? 'Sembunyikan' : 'Lihat'" aria-label="Tampilkan atau sembunyikan kata sandi">Lihat</button>
            </div>
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="text-sm text-indigo-700 hover:underline">Lupa kata sandi?</a>
        </div>
        <button type="submit" class="btn-primary w-full">Masuk</button>
    </form>

    @if (config('kampus.demo'))
        @php $quickAccounts = config('kampus.quick_accounts', []); @endphp
        <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-3">
            <div class="mb-2 text-xs font-semibold text-slate-700">Akses cepat per peran (kata sandi: <code>password</code>)</div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($quickAccounts as $email => $role)
                    <button type="button" class="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:border-indigo-600 hover:text-indigo-800"
                            onclick="document.getElementById('email').value='{{ $email }}';document.getElementById('password').value='password';document.getElementById('password').focus();">
                        {{ $role }}
                    </button>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-500">Klik peran untuk mengisi formulir, lalu tekan <strong>Masuk</strong>.</p>
        </div>
    @endif
</x-layouts.guest>
