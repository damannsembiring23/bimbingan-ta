<div>
    <x-page-header title="Rekap tugas akhir" subtitle="Semua judul di program studi Anda, dari pengajuan sampai lulus.">
        <x-slot:actions><a href="{{ $exportUrl }}" class="btn-secondary">Ekspor Excel</a></x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($statuses as $value => $label)
            <button type="button" wire:click="$set('status', '{{ $status === $value ? '' : $value }}')" class="card px-4 py-3 text-left {{ $status === $value ? 'ring-2 ring-indigo-600' : 'hover:bg-slate-50' }}">
                <div class="text-2xl font-semibold tabular-nums">{{ $counts[$value] ?? 0 }}</div>
                <div class="text-xs text-slate-500">{{ $label }}</div>
            </button>
        @endforeach
    </div>

    <div class="card">
        <div class="flex flex-wrap gap-3 border-b border-slate-200 p-4">
            <input wire:model.live.debounce.300ms="search" class="input max-w-xs" placeholder="Cari judul, nama, atau NIM" aria-label="Cari">
            <select wire:model.live="field" class="input max-w-xs" aria-label="Bidang"><option value="">Semua bidang</option>@foreach (config('kampus.fields') as $f)<option>{{ $f }}</option>@endforeach</select>
            @if ($programs->isNotEmpty())
                <select wire:model.live="prodi" class="input max-w-xs" aria-label="Program studi"><option value="">Semua prodi</option>@foreach ($programs as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Pembimbing</th><th class="text-right">Bimbingan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($rows as $t)
                        <tr>
                            <td><div class="font-medium">{{ $t->student->name }}</div><div class="font-mono text-xs text-slate-500">{{ $t->student->identity_number }}</div></td>
                            <td class="max-w-md"><a href="{{ route('theses.show', $t) }}" wire:navigate class="hover:text-indigo-700">{{ \Illuminate\Support\Str::limit($t->title, 120) }}</a><div class="text-xs text-slate-500">{{ $t->field }}</div></td>
                            <td class="text-sm">{{ $t->supervisors->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="text-right tabular-nums">{{ $t->approved_logs }}</td>
                            <td><x-status-badge :status="$t->status" />@if ($t->final_letter) <span class="text-sm font-semibold">{{ $t->final_letter }}</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-500">Tidak ada data yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $rows->links() }}</div>
    </div>
</div>
