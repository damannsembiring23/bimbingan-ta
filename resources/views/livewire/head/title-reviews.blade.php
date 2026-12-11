<div>
    <x-page-header title="Pengajuan judul" subtitle="Setujui judul sambil menetapkan pembimbing, minta perbaikan, atau tolak dengan alasan." />

    <div class="card mb-6">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Menunggu tinjauan ({{ $pending->count() }})</div>
        <ul class="divide-y divide-slate-100">
            @forelse ($pending as $t)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium">{{ $t->title }}</div>
                        <div class="text-sm text-slate-500">{{ $t->student->name }} · {{ $t->student->identity_number }} · {{ $t->field }} · diajukan {{ $t->updated_at->diffForHumans() }}</div>
                    </div>
                    <button type="button" wire:click="open({{ $t->id }})" class="btn-primary btn-sm">Tinjau</button>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada judul yang menunggu.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Baru ditinjau</div>
        <ul class="divide-y divide-slate-100">
            @forelse ($recent as $t)
                <li><a href="{{ route('theses.show', $t) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 hover:bg-slate-50">
                    <span class="min-w-0"><span class="font-medium">{{ $t->student->name }}</span> <span class="text-sm text-slate-500">· {{ \Illuminate\Support\Str::limit($t->title, 90) }}</span></span>
                    <x-status-badge :status="$t->status" />
                </a></li>
            @empty
                <li class="px-5 py-6 text-center text-sm text-slate-500">Belum ada.</li>
            @endforelse
        </ul>
    </div>

    <x-modal :show="(bool) $reviewing" title="Tinjau judul" max-width="max-w-3xl" close="$set('reviewId', null)">
        @if ($reviewing)
            <div class="space-y-4">
                <div>
                    <div class="text-sm text-slate-500">{{ $reviewing->student->name }} · {{ $reviewing->student->identity_number }} · {{ $reviewing->field }}</div>
                    <h3 class="mt-1 text-lg font-semibold leading-snug">{{ $reviewing->title }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $reviewing->background }}</p>
                    @if ($reviewing->method)<p class="mt-2 whitespace-pre-line text-sm text-slate-600"><span class="font-medium">Metode:</span> {{ $reviewing->method }}</p>@endif
                    @if ($reviewing->proposal_path)<a href="{{ route('theses.file', [$reviewing, 'proposal']) }}" class="mt-2 inline-block text-sm text-indigo-700 hover:underline">Unduh draf proposal</a>@endif
                </div>
                @if ($similar->isNotEmpty())
                    <details class="rounded-lg bg-slate-50 p-3 text-sm">
                        <summary class="cursor-pointer font-medium">Judul lain di bidang {{ $reviewing->field }} ({{ $similar->count() }}) — cek kemiripan</summary>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-slate-600">@foreach ($similar as $o)<li>{{ $o->title }} <span class="text-slate-400">({{ $o->student->name }})</span></li>@endforeach</ul>
                    </details>
                @endif
                <form wire:submit="decide" class="space-y-4 border-t border-slate-200 pt-4">
                    <div class="flex flex-wrap gap-4 text-sm">
                        @foreach (['approve' => 'Setujui', 'revise' => 'Minta perbaikan', 'reject' => 'Tolak'] as $v => $l)
                            <label class="flex items-center gap-2"><input type="radio" wire:model.live="decision" value="{{ $v }}"> {{ $l }}</label>
                        @endforeach
                    </div>
                    @if ($decision === 'approve')
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach (['Pembimbing utama', 'Pembimbing pendamping (opsional)'] as $i => $label)
                                <div>
                                    <label class="label" for="rs{{ $i }}">{{ $label }}</label>
                                    <select id="rs{{ $i }}" wire:model="supervisorIds.{{ $i }}" class="input">
                                        <option value="">{{ $i ? 'Tidak ada' : 'Pilih dosen' }}</option>
                                        @foreach ($lecturers as $l)
                                            <option value="{{ $l['id'] }}" @disabled($l['load'] >= $l['quota'])>{{ $l['name'] }} — {{ $l['load'] }}/{{ $l['quota'] }}{{ $l['expertise'] ? ' · '.$l['expertise'] : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-500">Angka di samping nama: bimbingan aktif / kuota. Dosen yang kuotanya penuh tidak bisa dipilih.</p>
                    @endif
                    <div>
                        <label class="label" for="rn">{{ $decision === 'approve' ? 'Catatan (opsional)' : 'Alasan / arahan perbaikan' }}</label>
                        <textarea id="rn" wire:model="note" rows="3" class="input"></textarea>
                    </div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('reviewId', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan keputusan</button></div>
                </form>
            </div>
        @endif
    </x-modal>
</div>
