<div>
    <x-page-header title="Ajukan judul tugas akhir" subtitle="Judul ditinjau kaprodi. Setelah disetujui, kaprodi menetapkan pembimbing dan kartu bimbingan Anda dibuka." />

    @if ($current?->status === \App\Enums\ThesisStatus::Revision)
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900"><span class="font-semibold">Kaprodi meminta perbaikan:</span> {{ $current->review_note }}</div>
    @elseif ($current?->status === \App\Enums\ThesisStatus::Rejected)
        <div class="mb-6 rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900"><span class="font-semibold">Judul sebelumnya ditolak:</span> {{ $current->review_note }} Silakan ajukan judul baru.</div>
    @endif

    <form wire:submit="submit" class="card max-w-3xl">
        <div class="grid gap-5 p-5 sm:grid-cols-3">
            <div class="sm:col-span-3"><label class="label" for="ft">Judul</label><textarea id="ft" wire:model="form.title" rows="2" class="input"></textarea>@error('form.title')<p class="error">{{ $message }}</p>@enderror</div>
            <div>
                <label class="label" for="ff">Bidang kajian</label>
                <select id="ff" wire:model="form.field" class="input"><option value="">Pilih</option>@foreach (config('kampus.fields') as $f)<option>{{ $f }}</option>@endforeach</select>
                @error('form.field')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2"><label class="label" for="fp">Draf proposal awal (opsional, PDF/DOC)</label><input id="fp" type="file" wire:model="proposal" class="block w-full text-sm">@error('proposal')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-3"><label class="label" for="fb">Latar belakang & rumusan masalah</label><textarea id="fb" wire:model="form.background" rows="7" class="input"></textarea><p class="mt-1 text-xs text-slate-500">Minimal 100 karakter: masalah apa yang diteliti, di mana, dan mengapa penting.</p>@error('form.background')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-3"><label class="label" for="fm">Rencana metode (opsional)</label><textarea id="fm" wire:model="form.method" rows="3" class="input"></textarea></div>
        </div>
        <div class="flex justify-end border-t border-slate-200 p-4"><button type="submit" class="btn-primary">Kirim ke kaprodi</button></div>
    </form>
</div>
