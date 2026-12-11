<div>
    <x-page-header title="Seminar & sidang" subtitle="Jadwalkan ujian, tetapkan penguji, lalu tetapkan hasil setelah semua penguji memberi nilai." />

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Perlu dijadwalkan ({{ $requested->count() }})</div>
            <ul class="divide-y divide-slate-100">
                @forelse ($requested as $e)
                    <li><a href="{{ route('theses.show', $e->thesis_id) }}" wire:navigate class="block px-5 py-3 hover:bg-slate-50">
                        <div class="flex items-center gap-2"><span class="font-medium">{{ $e->thesis->student->name }}</span><x-status-badge :status="$e->kind" /></div>
                        <div class="truncate text-sm text-slate-500">{{ $e->thesis->title }}</div>
                        <div class="text-xs text-slate-400">Mendaftar {{ $e->created_at->diffForHumans() }}</div>
                    </a></li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada pendaftaran baru.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Menunggu penetapan hasil ({{ $awaiting->count() }})</div>
            <ul class="divide-y divide-slate-100">
                @forelse ($awaiting as $e)
                    @php $scored = $e->examiners->whereNotNull('scored_at')->count(); @endphp
                    <li><a href="{{ route('theses.show', $e->thesis_id) }}" wire:navigate class="block px-5 py-3 hover:bg-slate-50">
                        <div class="flex items-center gap-2"><span class="font-medium">{{ $e->thesis->student->name }}</span><x-status-badge :status="$e->kind" /></div>
                        <div class="text-sm text-slate-500">{{ $e->scheduled_at->translatedFormat('j M Y H:i') }} · nilai masuk {{ $scored }}/{{ $e->examiners->count() }}</div>
                    </a></li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Semua hasil sudah ditetapkan.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Jadwal mendatang</div>
        <table class="table-base">
            <thead><tr><th>Waktu</th><th>Ruang</th><th>Ujian</th><th>Mahasiswa</th><th>Penguji</th></tr></thead>
            <tbody>
                @forelse ($upcoming as $e)
                    <tr>
                        <td class="whitespace-nowrap tabular-nums">{{ $e->scheduled_at->translatedFormat('D, j M') }} {{ $e->scheduled_at->format('H:i') }}</td>
                        <td>{{ $e->room }}</td>
                        <td><x-status-badge :status="$e->kind" /></td>
                        <td><a href="{{ route('theses.show', $e->thesis_id) }}" wire:navigate class="font-medium hover:text-indigo-700">{{ $e->thesis->student->name }}</a></td>
                        <td class="text-sm">{{ $e->examiners->map(fn ($x) => $x->lecturer->name)->implode(', ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada jadwal.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
