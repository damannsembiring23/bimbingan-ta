{{-- Meta bersama untuk semua layout: ikon, warna tema, dan larangan pengindeksan. --}}
<meta name="description" content="{{ config('app.name') }} — {{ config('kampus.app_tagline') }}">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#3730a3">
<meta name="author" content="{{ config('kampus.developer.name') }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
