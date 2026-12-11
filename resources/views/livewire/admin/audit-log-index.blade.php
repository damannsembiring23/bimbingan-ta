<div>
    <x-page-header title="Audit Log" subtitle="Jejak setiap perubahan data penting: siapa, kapan, dari mana, nilai lama dan nilai baru." />

    <div class="card">
        <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-5">
            <select wire:model.live="event" class="input">
                <option value="">Semua aksi</option>
                <option value="created">Tambah</option>
                <option value="updated">Ubah</option>
                <option value="deleted">Hapus</option>
            </select>
            <select wire:model.live="model" class="input">
                <option value="">Semua data</option>
                @foreach ($models as $type)
                    <option value="{{ $type }}">{{ class_basename($type) }}</option>
                @endforeach
            </select>
            <select wire:model.live="userId" class="input">
                <option value="">Semua pengguna</option>
                @foreach ($users as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="from" class="input">
            <input type="date" wire:model.live="to" class="input">
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Data</th><th>Kolom berubah</th><th>IP</th><th></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr wire:key="log-{{ $log->id }}">
                        <td class="whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td>
                            <span class="badge {{ ['created' => 'bg-emerald-100 text-emerald-800', 'updated' => 'bg-sky-100 text-sky-800', 'deleted' => 'bg-rose-100 text-rose-800'][$log->event] ?? 'bg-slate-100' }}">
                                {{ ['created' => 'Tambah', 'updated' => 'Ubah', 'deleted' => 'Hapus'][$log->event] ?? $log->event }}
                            </span>
                        </td>
                        <td>{{ $log->model_name }} #{{ $log->auditable_id }}</td>
                        <td class="max-w-xs truncate text-xs text-slate-500">{{ implode(', ', array_keys($log->new_values ?? $log->old_values ?? [])) }}</td>
                        <td class="text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                        <td class="text-right"><button type="button" wire:click="show({{ $log->id }})" class="btn-secondary btn-sm">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada catatan pada filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $logs->links() }}</div>
    </div>

    <x-modal :show="$detail !== null" title="Detail perubahan" close="$set('detailId', null)" max-width="max-w-3xl">
        @if ($detail)
            <p class="mb-3 text-sm text-slate-600">
                {{ $detail->user?->name ?? 'Sistem' }} · {{ $detail->created_at->format('d/m/Y H:i:s') }} ·
                {{ $detail->model_name }} #{{ $detail->auditable_id }}<br>
                <span class="text-xs text-slate-500">{{ $detail->url }}</span>
            </p>
            @php $keys = array_unique(array_merge(array_keys($detail->old_values ?? []), array_keys($detail->new_values ?? []))); @endphp
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>Kolom</th><th>Nilai lama</th><th>Nilai baru</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($keys as $key)
                        <tr>
                            <td class="font-mono text-xs">{{ $key }}</td>
                            <td class="text-xs text-rose-700">{{ is_scalar($detail->old_values[$key] ?? null) ? $detail->old_values[$key] : json_encode($detail->old_values[$key] ?? null) }}</td>
                            <td class="text-xs text-emerald-700">{{ is_scalar($detail->new_values[$key] ?? null) ? $detail->new_values[$key] : json_encode($detail->new_values[$key] ?? null) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-modal>
</div>
