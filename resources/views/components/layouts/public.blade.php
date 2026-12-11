@props(['title' => null, 'description' => null])
@php
    $campus = \App\Support\CampusInfo::get();
    $pageTitle = $title ? $title.' | '.config('kampus.app_title').' '.$campus['name'] : config('kampus.app_title').' '.$campus['name'];
    $metaDescription = $description ?: (config('kampus.app_tagline') ?: $campus['about']);
    $nav = \App\Support\PublicNav::items();
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    {{-- Halaman publik boleh diindeks mesin pencari (berbeda dengan aplikasi internal). --}}
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="id_ID">
    <meta name="theme-color" content="#1c2554">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:500,600,700&display=swap">
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'CollegeOrUniversity',
        'name' => $campus['name'],
        'description' => $campus['about'] ?: null,
        'url' => route('public.home'),
        'telephone' => $campus['phone'] ?: null,
        'email' => $campus['email'] ?: null,
        'address' => $campus['address'] ? ['@type' => 'PostalAddress', 'streetAddress' => $campus['address'], 'addressCountry' => 'ID'] : null,
    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="site min-h-screen bg-white font-sans text-[#1f2a37] antialiased">
<a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Langsung ke isi</a>
@include('partials.campus-network')

<header x-data="{ open: false }" class="sticky top-0 z-30 border-b border-[#d9dcf2] bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-[4.5rem] max-w-6xl items-center gap-6 px-5">
        <a href="{{ route('public.home') }}" class="flex min-w-0 items-center gap-3">
            <x-logo class="h-10 w-10 shrink-0" />
            <span class="min-w-0 leading-tight">
                <span class="block font-display text-lg font-bold text-[#1c2554]">{{ config('kampus.app_title') }}</span>
                <span class="block truncate text-xs text-[#4b5563]">{{ $campus['name'] }}</span>
            </span>
        </a>

        <nav class="ml-auto hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                   class="rounded-lg px-3 py-2 text-[15px] font-medium {{ $item['active'] ? 'text-[#1c2554] underline decoration-[#f2b63d] decoration-[3px] underline-offset-8' : 'text-[#41525f] hover:text-[#1c2554]' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2 lg:ml-2">
            <a href="{{ route('login') }}" class="hidden items-center gap-2 rounded-full bg-[#1c2554] px-4 py-2 text-sm font-semibold text-white hover:bg-[#3730a3] sm:flex">
                <x-icon name="user" class="h-4 w-4" /> Masuk {{ config('app.name') }}
            </a>
            <button type="button" class="rounded-lg p-2 text-[#1c2554] hover:bg-[#eef0fb] lg:hidden" @click="open = ! open" :aria-expanded="open" aria-label="Menu">
                <x-icon name="menu" class="h-6 w-6" x-show="! open" />
                <x-icon name="x" class="h-6 w-6" x-show="open" x-cloak />
            </button>
        </div>
    </div>
    <nav x-show="open" x-cloak x-collapse class="border-t border-[#d9dcf2] lg:hidden" aria-label="Navigasi utama">
        <div class="mx-auto max-w-6xl px-5 py-3">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" @click="open = false" class="block rounded-lg px-3 py-3 text-base font-medium text-[#1c2554] hover:bg-[#eef0fb]">{{ $item['label'] }}</a>
            @endforeach
            <a href="{{ route('login') }}" class="mt-2 flex items-center justify-center gap-2 rounded-full bg-[#1c2554] px-4 py-3 font-semibold text-white">
                <x-icon name="user" class="h-4 w-4" /> Masuk {{ config('app.name') }}
            </a>
        </div>
    </nav>
</header>

<main id="isi">
    {{ $slot }}
</main>

<footer class="bg-[#1c2554] text-[#d4d8f0]">
    <div id="kontak" class="mx-auto grid max-w-6xl scroll-mt-24 gap-10 px-5 py-12 md:grid-cols-[1.4fr_1fr_1fr]">
        <div>
            <div class="flex items-center gap-3">
                <x-logo class="h-10 w-10" />
                <span class="font-display text-lg font-bold text-white">{{ $campus['name'] }}</span>
            </div>
            @if ($campus['about'])
                <p class="mt-4 max-w-sm text-sm leading-relaxed">{{ $campus['about'] }}</p>
            @endif
            @if ($campus['license'])
                <p class="mt-3 text-xs text-[#a5acd6]">{{ $campus['license'] }}</p>
            @endif
        </div>
        <div>
            <h2 class="font-display text-base font-semibold text-white">Halaman</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('public.home') }}" class="hover:text-white">Beranda</a></li>
                @foreach ($nav as $item)
                    <li><a href="{{ $item['href'] }}" class="hover:text-white">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="font-display text-base font-semibold text-white">Hubungi kami</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @if ($campus['address'])<li class="flex gap-2"><x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0" /> {{ $campus['address'] }}</li>@endif
                @if ($campus['phone'])<li class="flex gap-2"><x-icon name="phone" class="mt-0.5 h-4 w-4 shrink-0" /> <a href="{{ $campus['phone_href'] }}" class="hover:text-white">{{ $campus['phone'] }}</a></li>@endif
                @if ($campus['email'])<li class="flex gap-2"><x-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0" /> <a href="mailto:{{ $campus['email'] }}" class="hover:text-white">{{ $campus['email'] }}</a></li>@endif
                @if ($campus['hours'])<li class="flex gap-2"><x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0" /> Layanan akademik: {{ $campus['hours'] }}</li>@endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-5 py-4 text-xs text-[#a5acd6]">
            <span>&copy; {{ date('Y') }} {{ $campus['name'] }}</span>
            <span class="flex flex-wrap items-center gap-4">
                <span>Sistem informasi oleh <a href="{{ config('kampus.developer.url') }}" target="_blank" rel="noopener" class="text-[#d4d8f0] hover:text-white">{{ config('kampus.developer.name') }}</a></span>
                <a href="{{ route('login') }}" class="rounded-md border border-white/20 px-2.5 py-1 text-[#d4d8f0] hover:border-white/40 hover:text-white">Masuk {{ config('app.name') }}</a>
            </span>
        </div>
    </div>
</footer>

@livewireScripts
</body>
</html>
