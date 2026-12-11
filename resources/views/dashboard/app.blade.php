@isset($app['mine'])
    @php $t = $app['mine']; @endphp
    <div class="card card-body">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <x-status-badge :status="$t->status" />
                <h2 class="mt-2 text-lg font-semibold leading-snug">{{ $t->title }}</h2>
                <div class="mt-1 text-sm text-slate-500">{{ $t->supervisors->pluck('name')->implode(' · ') ?: 'Pembimbing belum ditetapkan' }}</div>
            </div>
            <a href="{{ route('theses.mine') }}" wire:navigate class="btn-primary">Buka tugas akhir</a>
        </div>
        @if ($t->status->isActive() && $app['mine_next'])
            @php $min = $app['mine_next']->minimumLogs(); $pct = min(100, round($app['mine_logs'] / max(1, $min) * 100)); @endphp
            <div class="mt-5">
                <div class="flex justify-between text-sm"><span>Bimbingan disetujui menuju {{ strtolower($app['mine_next']->label()) }}</span><span class="font-semibold tabular-nums">{{ $app['mine_logs'] }}/{{ $min }}</span></div>
                <div class="mt-2 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-indigo-600" style="width: {{ $pct }}%"></div></div>
            </div>
        @endif
        @if ($app['mine_exam'] ?? null)
            <p class="mt-4 rounded-lg bg-indigo-50 p-3 text-sm text-indigo-900">{{ $app['mine_exam']->kind->label() }}: {{ $app['mine_exam']->scheduled_at ? $app['mine_exam']->scheduled_at->translatedFormat('l, j F Y H:i').' di '.$app['mine_exam']->room : 'menunggu dijadwalkan kaprodi' }}.</p>
        @endif
    </div>
@elseif (auth()->user()->can('thesis.own'))
    <div class="card card-body flex flex-wrap items-center justify-between gap-4">
        <div><h2 class="text-lg font-semibold">Belum mengajukan judul</h2><p class="text-sm text-slate-600">Ajukan judul dan latar belakang singkat; kaprodi akan meninjau dan menetapkan pembimbing.</p></div>
        <a href="{{ route('theses.mine') }}" wire:navigate class="btn-primary">Ajukan judul</a>
    </div>
@endisset

@isset($app['stats'])
    @push('dashboard-stats')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat icon="inbox" label="Judul menunggu tinjauan" :value="$app['stats']['submitted']" />
        <x-stat icon="book" label="Tugas akhir berjalan" :value="$app['stats']['active']" />
        <x-stat icon="award" label="Lulus sidang tahun ini" :value="$app['stats']['finished']" />
        <x-stat icon="clock" label="Tanpa bimbingan 60 hari" :value="$app['stats']['stalled']" />
    </div>
    @endpush
@endisset

@isset($app['to_sign'])
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Menunggu paraf</span><a href="{{ route('lecturer.supervisees') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">Mahasiswa bimbingan</a></div>
            <ul class="divide-y divide-slate-100">
                @forelse ($app['to_sign'] as $log)
                    <li><a href="{{ route('theses.show', $log->thesis_id) }}" wire:navigate class="block px-5 py-3 hover:bg-slate-50"><span class="font-medium">{{ $log->thesis->student->name }}</span> <span class="text-sm text-slate-500">· {{ $log->topic }} · {{ $log->met_on->translatedFormat('j M') }}</span></a></li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Semua catatan bimbingan sudah diparaf.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Jadwal menguji</span><a href="{{ route('lecturer.exams') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">Semua</a></div>
            <ul class="divide-y divide-slate-100">
                @forelse ($app['my_exams'] as $e)
                    <li><a href="{{ route('theses.show', $e->thesis_id) }}" wire:navigate class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span><span class="font-medium">{{ $e->thesis->student->name }}</span> <span class="text-sm text-slate-500">· {{ $e->kind->label() }}</span></span><span class="text-sm tabular-nums text-slate-600">{{ $e->scheduled_at->translatedFormat('D j M, H:i') }}</span></a></li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada jadwal menguji.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endisset
