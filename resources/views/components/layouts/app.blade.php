@props(['title' => null])
@use('App\Models\Setting')
@use('App\Support\Navigation')
@php
    $campusName = Setting::valueOf('campus_name');
    $crumb = Navigation::current();
    $user = auth()->user();
    $roleLabel = $user->getRoleNames()->map(fn ($r) => \Illuminate\Support\Str::of($r)->replace('-', ' ')->title())->implode(', ');
    $gatewayMode = config('payment.mode');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <x-head-meta />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-slate-100 font-sans text-slate-900 antialiased">
{{-- Garis progres tipis saat Livewire sedang memproses (muncul bila lebih dari 250 ms) --}}
<div id="progress" class="pointer-events-none fixed inset-x-0 top-0 z-[60] h-0.5 origin-left scale-x-0 bg-amber-400 opacity-0 transition-[transform,opacity] duration-300"></div>

<div x-data="{ sidebar: false, compact: $persist(false).as('nav.compact') }" class="min-h-screen lg:flex">
    {{-- ================= SIDEBAR ================= --}}
    <aside :class="[sidebar ? 'translate-x-0' : '-translate-x-full', compact ? 'lg:w-[4.5rem]' : 'lg:w-64']"
           class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-indigo-900 text-indigo-50 transition-[transform,width] duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-4" :class="compact ? 'lg:justify-center lg:px-0' : ''">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" title="{{ config('app.name') }}">
                <x-logo class="h-9 w-9 shrink-0 rounded-lg ring-1 ring-white/20" />
                <span class="min-w-0 leading-tight" x-show="! compact">
                    <span class="block text-sm font-semibold text-white">{{ config('app.name') }}</span>
                    <span class="block truncate text-xs text-indigo-200">{{ $campusName }}</span>
                </span>
            </a>
            <button type="button" class="ml-auto rounded-lg p-1.5 text-indigo-200 hover:bg-white/10 lg:hidden" @click="sidebar = false" aria-label="Tutup menu">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto overscroll-contain [scrollbar-width:thin]"><x-sidebar /></div>

        <div class="shrink-0 border-t border-white/10 p-3">
            <button type="button" @click="compact = ! compact"
                    class="hidden w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-indigo-200 hover:bg-white/5 hover:text-white lg:flex"
                    :class="compact ? 'justify-center px-0' : ''"
                    :title="compact ? 'Perlebar menu' : 'Ringkas menu'">
                <x-icon name="sidebar" class="h-5 w-5 shrink-0 transition-transform" x-bind:class="compact ? 'rotate-180' : ''" />
                <span x-show="! compact">Ringkas menu</span>
            </button>
            <a href="{{ config('jaringan.portal') }}" x-show="! compact" class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-indigo-200 hover:bg-white/5 hover:text-white">&larr; Portal kampus &amp; aplikasi lain</a>
            <div class="px-3 pt-2 text-[11px] leading-relaxed text-indigo-300" x-show="! compact">
                {{ config('app.name') }} v{{ config('kampus.version') }} · Dikembangkan oleh
                <a href="{{ config('kampus.developer.url') }}" target="_blank" rel="noopener" class="font-medium text-indigo-100 hover:underline">{{ config('kampus.developer.name') }}</a>
            </div>
        </div>
    </aside>
    <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- ================= NAVBAR ================= --}}
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="flex h-16 items-center gap-2 px-4 lg:gap-3 lg:px-8">
                <button type="button" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 sm:hidden" aria-label="Dashboard">
                    <x-logo class="h-7 w-7" />
                </a>

                <div class="min-w-0 flex-1 sm:flex-none"><livewire:layout.global-search /></div>

                <div class="ml-auto flex items-center gap-1 lg:gap-2">
                    @includeIf('partials.topbar-action')

                    <div class="hidden items-center gap-1.5 rounded-lg px-2 text-sm tabular-nums text-slate-500 xl:flex"
                         x-data="{ now: new Date() }" x-init="setInterval(() => now = new Date(), 1000)" title="Jam di komputer ini">
                        <x-icon name="clock" class="h-4 w-4" />
                        <span x-text="now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })">{{ now()->format('H.i') }}</span>
                    </div>

                    <livewire:layout.task-bell />

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = ! open" class="flex items-center gap-2 rounded-lg py-1 pl-1 pr-2 hover:bg-slate-100" :aria-expanded="open">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-700 text-xs font-semibold text-white">{{ $user->initials() }}</span>
                            <span class="hidden text-left text-sm lg:block">
                                <span class="block max-w-40 truncate font-medium leading-tight">{{ $user->name }}</span>
                                <span class="block text-xs leading-tight text-slate-500">{{ $roleLabel }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 lg:block" />
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" x-transition.origin.top.right
                             class="absolute right-0 z-30 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <div class="truncate text-sm font-semibold">{{ $user->name }}</div>
                                <div class="truncate text-xs text-slate-500">{{ $user->email }}</div>
                                <div class="mt-1 inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-800">{{ $roleLabel }}</div>
                            </div>
                            <a href="{{ route('profile') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50">
                                <x-icon name="user" class="h-4 w-4 text-slate-500" /> Profil &amp; keamanan
                            </a>
                            <a href="{{ route('public.home') }}" target="_blank" rel="noopener" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50">
                                <x-icon name="external" class="h-4 w-4 text-slate-500" /> Lihat website kampus
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-rose-600 hover:bg-rose-50">
                                    <x-icon name="logout" class="h-4 w-4" /> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- ================= ISI ================= --}}
        <main class="flex-1 p-4 lg:p-8">
            @if ($crumb && $crumb[1]['route'] !== 'dashboard')
                <nav class="mb-3 flex flex-wrap items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-indigo-700">Beranda</a>
                    @if ($crumb[1]['route'] !== 'dashboard')
                        <x-icon name="chevron-right" class="h-3 w-3" />
                        <span>{{ $crumb[0] }}</span>
                        <x-icon name="chevron-right" class="h-3 w-3" />
                        @if (isset($title) && $title !== $crumb[1]['label'] && ! request()->routeIs($crumb[1]['route']))
                            <a href="{{ route($crumb[1]['route']) }}" class="hover:text-indigo-700">{{ $crumb[1]['label'] }}</a>
                            <x-icon name="chevron-right" class="h-3 w-3" />
                            <span class="font-medium text-slate-700">{{ $title }}</span>
                        @else
                            <span class="font-medium text-slate-700">{{ $crumb[1]['label'] }}</span>
                        @endif
                    @endif
                </nav>
            @endif

            @if (session('success'))
                <div class="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" /> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
            @endif

            {{ $slot }}
        </main>

        {{-- ================= FOOTER ================= --}}
        <footer class="border-t border-slate-200 bg-white px-4 py-3 text-xs text-slate-500 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
                <div>&copy; {{ date('Y') }} {{ $campusName }} · {{ config('app.name') }} v{{ config('kampus.version') }}</div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span class="flex items-center gap-1.5" title="Mode pembayaran QRIS">
                        <span class="h-2 w-2 rounded-full {{ $gatewayMode === 'production' ? 'bg-emerald-500' : ($gatewayMode === 'sandbox' ? 'bg-sky-500' : 'bg-slate-400') }}"></span>
                        QRIS: {{ ['production' => 'Produksi', 'sandbox' => 'Sandbox', 'simulation' => 'Simulasi'][$gatewayMode] ?? $gatewayMode }}
                    </span>
                    @if (filled(config('kampus.support_contact')))
                        <span class="flex items-center gap-1.5"><x-icon name="help" class="h-3.5 w-3.5" /> Bantuan: {{ config('kampus.support_contact') }}</span>
                    @endif
                    <span class="hidden items-center gap-1 sm:flex"><kbd class="rounded border border-slate-300 bg-slate-50 px-1 text-[10px]">Ctrl K</kbd> cari cepat</span>
                </div>
            </div>
        </footer>
    </div>
</div>

{{-- Notifikasi singkat dari komponen Livewire: $this->dispatch('notify', message: '...', type: 'success|error') --}}
<div x-data="{ toasts: [] }"
     @notify.window="const t = { id: Date.now(), message: $event.detail.message, type: $event.detail.type ?? 'success' }; toasts.push(t); setTimeout(() => toasts = toasts.filter(x => x.id !== t.id), 4500)"
     class="fixed inset-x-4 bottom-4 z-50 flex flex-col gap-2 sm:left-auto sm:w-80" role="status" aria-live="polite">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition :class="toast.type === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
             class="rounded-lg border px-4 py-3 text-sm shadow-lg" x-text="toast.message"></div>
    </template>
</div>

@livewireScripts
<script>
    // Cetak struk otomatis lewat iframe tersembunyi (tidak diblokir pop-up blocker).
    // Komponen memicu: $this->dispatch('print-receipt', url: ...)
    if (! window.__printReceipt) window.addEventListener('print-receipt', window.__printReceipt = (e) => {
        document.getElementById('receipt-frame')?.remove();
        const f = document.createElement('iframe');
        f.id = 'receipt-frame';
        f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
        f.src = e.detail.url;
        document.body.appendChild(f);
    });

    // Garis progres: tampil hanya bila permintaan ke server lebih dari 250 ms.
    document.addEventListener('livewire:init', () => {
        const bar = document.getElementById('progress');
        let active = 0, timer = null;
        const start = () => {
            if (active++ > 0) return;
            timer = setTimeout(() => { bar.style.opacity = '1'; bar.style.transform = 'scaleX(0.7)'; }, 250);
        };
        const stop = () => {
            if (--active > 0) return;
            clearTimeout(timer);
            bar.style.transform = 'scaleX(1)';
            setTimeout(() => { bar.style.opacity = '0'; bar.style.transform = 'scaleX(0)'; }, 200);
        };
        Livewire.hook('request', ({ succeed, fail }) => { start(); succeed(stop); fail(stop); });
    });
</script>
</body>
</html>
