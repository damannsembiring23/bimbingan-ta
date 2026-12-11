@use('App\Support\Format')
<div>
    @php
        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
        $tasks = \App\Support\WorkCounts::tasks(auth()->user());
        $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(',')->explode(' ')->reject(fn ($w) => str_ends_with($w, '.'))->first() ?? auth()->user()->name;
    @endphp
    <x-page-header :title="$greeting.', '.$firstName" :subtitle="Format::longDate(now())" />

    @if ($tasks)
        <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($tasks as $task)
                <a href="{{ route($task['route']) }}" wire:navigate class="group flex items-center gap-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 hover:border-amber-300 hover:bg-amber-100">
                    <span class="text-3xl font-bold tabular-nums text-amber-700">{{ $task['count'] }}</span>
                    <span class="flex-1 text-sm leading-snug text-amber-900">{{ ucfirst($task['label']) }}</span>
                    <x-icon name="arrow-right" class="h-4 w-4 text-amber-600 transition-transform group-hover:translate-x-0.5" />
                </a>
            @endforeach
        </div>
    @endif

    @can('settings.manage')
        @if (blank(\App\Models\Setting::valueOf('campus_address')))
            <a href="{{ route('admin.settings') }}" class="mb-6 flex items-center justify-between gap-4 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-amber-900 hover:bg-amber-100">
                <span><span class="font-semibold">Lengkapi Profil Kampus.</span> Alamat, telepon, rekening, dan nama rektor dipakai di kop dokumen dan bukti bayar.</span>
                <span class="shrink-0 text-sm font-medium">Isi sekarang</span>
            </a>
        @endif
    @endcan

    @php
        // Kartu angka (dashboard-stats) tampil selebar halaman seperti SIAKAD; isi lain di kolom kiri, pengumuman di kanan.
        $appContent = view()->exists('dashboard.app') ? view('dashboard.app', ['app' => $app])->render() : '';
    @endphp
    @if (trim($__env->yieldPushContent('dashboard-stats')) !== '')
        <div class="mb-6 space-y-6">@stack('dashboard-stats')</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            {!! $appContent !!}
        </div>
        @include('livewire.partials.announcement-list')
    </div>
</div>
