@props(['title' => null])
@use('App\Models\Setting')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Masuk' }} · {{ config('app.name') }}</title>
    <x-head-meta />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-50 to-slate-100 font-sans text-slate-900 antialiased">
<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <x-logo class="mx-auto h-14 w-14 drop-shadow-sm" />
            <div class="mt-3 text-xl font-semibold">{{ config('app.name') }}</div>
            <p class="text-sm text-slate-500">{{ Setting::valueOf('campus_name') }}</p>
        </div>
        <div class="card card-body">
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </div>
        <p class="mt-4 text-center text-sm"><a href="{{ route('public.home') }}" class="font-medium text-indigo-700 hover:underline">Kembali ke website kampus</a></p>
        <footer class="mt-6 space-y-1 text-center text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} {{ Setting::valueOf('campus_name') }}</p>
            <p>{{ config('app.name') }} v{{ config('kampus.version') }} · Dikembangkan oleh
                <a href="{{ config('kampus.developer.url') }}" target="_blank" rel="noopener" class="font-medium text-indigo-700 hover:underline">{{ config('kampus.developer.name') }}</a>
            </p>
        </footer>
    </div>
</div>
@livewireScripts
</body>
</html>
