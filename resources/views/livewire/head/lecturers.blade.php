<div>
    <x-page-header title="Beban bimbingan dosen" subtitle="Bimbingan aktif dibanding kuota, untuk membagi pembimbing secara merata." />
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Dosen</th><th>Keahlian</th><th class="w-64">Bimbingan aktif</th><th class="text-right">Jadwal menguji</th>@if ($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @foreach ($lecturers as $l)
                    @php $pct = $l->quota() ? min(100, round($l->load_active / $l->quota() * 100)) : 100; @endphp
                    <tr wire:key="l-{{ $l->id }}">
                        <td><div class="font-medium">{{ $l->name }}</div><div class="text-xs text-slate-500">{{ $l->studyProgram?->name ?? '—' }}</div></td>
                        <td class="text-sm">
                            @if ($editId === $l->id)
                                <input wire:model="edit.expertise" class="input" aria-label="Keahlian">
                            @else
                                {{ $l->expertise ?? '—' }}
                            @endif
                        </td>
                        <td>
                            @if ($editId === $l->id)
                                <div class="flex items-center gap-2"><span class="text-sm">Kuota</span><input type="number" min="0" max="30" wire:model="edit.quota" class="input w-20" aria-label="Kuota"></div>
                                @error('edit.quota')<p class="error">{{ $message }}</p>@enderror
                            @else
                                <div class="flex items-center gap-3">
                                    <div class="h-2 flex-1 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $pct >= 100 ? 'bg-rose-500' : ($pct >= 75 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $pct }}%"></div></div>
                                    <span class="w-14 text-right text-sm tabular-nums">{{ $l->load_active }}/{{ $l->quota() }}</span>
                                </div>
                            @endif
                        </td>
                        <td class="text-right tabular-nums">{{ $l->examining }}</td>
                        @if ($canEdit)
                            <td class="text-right">
                                @if ($editId === $l->id)
                                    <button type="button" wire:click="save" class="btn-primary btn-sm">Simpan</button>
                                @else
                                    <button type="button" wire:click="startEdit({{ $l->id }})" class="btn-secondary btn-sm">Ubah</button>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
