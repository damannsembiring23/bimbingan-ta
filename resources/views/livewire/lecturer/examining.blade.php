@use('App\Support\Format')
<div>
    <x-page-header title="Jadwal menguji" subtitle="Seminar proposal dan sidang akhir tempat Anda menjadi penguji atau pembimbing." />

    @foreach ([['Perlu diberi nilai', $toScore, 'Tidak ada ujian yang menunggu nilai Anda.'], ['Akan datang', $upcoming, 'Belum ada jadwal menguji.'], ['Selesai', $done, 'Belum ada ujian selesai.']] as [$heading, $rows, $empty])
        <div class="card mb-6">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">{{ $heading }} <span class="text-sm font-normal text-slate-500">({{ $rows->count() }})</span></div>
            <ul class="divide-y divide-slate-100">
                @forelse ($rows as $e)
                    @php $role = $e->examiners->firstWhere('lecturer_id', $me); @endphp
                    <li><a href="{{ route('theses.show', $e->thesis_id) }}" wire:navigate class="grid gap-2 px-5 py-3 hover:bg-slate-50 sm:grid-cols-[11rem_1fr_auto] sm:items-center">
                        <span class="text-sm tabular-nums text-slate-600">{{ $e->scheduled_at->translatedFormat('D, j M Y') }}<br>{{ $e->scheduled_at->format('H:i') }} · {{ $e->room }}</span>
                        <span class="min-w-0">
                            <span class="font-medium">{{ $e->thesis->student->name }}</span> <x-status-badge :status="$e->kind" />
                            <span class="block truncate text-sm text-slate-500">{{ $e->thesis->title }}</span>
                        </span>
                        <span class="text-sm text-slate-600">{{ $role?->roleLabel() }}@if ($e->result) · <x-status-badge :status="$e->result" /> {{ Format::decimal($e->score) }}@endif</span>
                    </a></li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-slate-500">{{ $empty }}</li>
                @endforelse
            </ul>
        </div>
    @endforeach
</div>
