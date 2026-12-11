<div>
    <x-page-header title="Mahasiswa bimbingan" :subtitle="'Beban bimbingan aktif '.$load.' dari kuota '.$quota.' mahasiswa'" />

    @if ($pending->isNotEmpty())
        <div class="card mb-6">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Menunggu paraf Anda ({{ $pending->count() }})</div>
            <ul class="divide-y divide-slate-100">
                @foreach ($pending as $log)
                    <li><a href="{{ route('theses.show', $log->thesis_id) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 hover:bg-slate-50">
                        <span><span class="font-medium">{{ $log->thesis->student->name }}</span> <span class="text-sm text-slate-500">· {{ $log->topic }}</span></span>
                        <span class="text-sm text-slate-500">{{ $log->met_on->translatedFormat('j M Y') }}</span>
                    </a></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 flex gap-2">
        @foreach (['aktif' => 'Sedang berjalan', 'lulus' => 'Sudah lulus', 'semua' => 'Semua'] as $key => $label)
            <button type="button" wire:click="$set('filter', '{{ $key }}')" class="rounded-full px-4 py-1.5 text-sm {{ $filter === $key ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Tahap</th><th class="text-right">Bimbingan</th><th>Terakhir bertemu</th></tr></thead>
            <tbody>
                @forelse ($theses as $t)
                    <tr>
                        <td><div class="font-medium">{{ $t->student->name }}</div><div class="font-mono text-xs text-slate-500">{{ $t->student->identity_number }}</div></td>
                        <td class="max-w-md"><a href="{{ route('theses.show', $t) }}" wire:navigate class="hover:text-indigo-700">{{ \Illuminate\Support\Str::limit($t->title, 110) }}</a></td>
                        <td><x-status-badge :status="$t->status" /></td>
                        <td class="text-right tabular-nums">{{ $t->approved_logs }} @if ($t->pending_logs)<span class="badge bg-amber-100 text-amber-800">+{{ $t->pending_logs }}</span>@endif</td>
                        <td class="text-sm {{ $t->last_met && \Carbon\Carbon::parse($t->last_met)->lt(now()->subDays(30)) && $t->status->isActive() ? 'font-medium text-rose-600' : 'text-slate-600' }}">{{ $t->last_met ? \Carbon\Carbon::parse($t->last_met)->translatedFormat('j M Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada mahasiswa bimbingan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-sm text-slate-500">Tanggal merah: mahasiswa belum bimbingan lebih dari 30 hari.</p>
</div>
