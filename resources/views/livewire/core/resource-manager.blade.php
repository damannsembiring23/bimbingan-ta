<div>
    <x-page-header :title="$heading" :subtitle="$subheading">
        <x-slot:actions>
            @if ($this->canEdit())
                <button type="button" wire:click="create" class="btn-primary">+ Tambah</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari..." class="input max-w-xs">
            @if ($toolbar)
                @include($toolbar)
            @endif
            <div wire:loading class="text-xs text-slate-500">Memuat...</div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                <tr>
                    @foreach ($columns as $key => $column)
                        <th>
                            @if ($this->isSortable($key))
                                <button type="button" wire:click="sortBy('{{ $key }}')" class="inline-flex items-center gap-1 uppercase">
                                    {{ $column['label'] }}
                                    @if ($sortField === $key)
                                        <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            @else
                                {{ $column['label'] }}
                            @endif
                        </th>
                    @endforeach
                    <th class="text-right">Aksi</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr wire:key="row-{{ $row->getKey() }}">
                        @foreach ($columns as $key => $column)
                            <td>
                                @if (($column['format'] ?? null) === 'link')
                                    <a href="{{ route($column['route'], $row) }}" wire:navigate class="font-medium text-indigo-700 hover:underline">{{ $this->cell($row, $key, $column) }}</a>
                                @elseif (($column['format'] ?? null) === 'badge')
                                    @php $v = data_get($row, $key); @endphp
                                    <span class="badge {{ $v?->color() ?? 'bg-slate-100 text-slate-600' }}">{{ $this->cell($row, $key, $column) }}</span>
                                @elseif (($column['format'] ?? null) === 'bool')
                                    <span class="badge {{ data_get($row, $key) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $this->cell($row, $key, $column) }}</span>
                                @else
                                    {{ $this->cell($row, $key, $column) }}
                                @endif
                            </td>
                        @endforeach
                        <td class="whitespace-nowrap text-right">
                            @if ($this->canEdit())
                            <button type="button" wire:click="edit(@js($row->getKey()))" class="btn-secondary btn-sm">Ubah</button>
                            <button type="button" wire:click="delete(@js($row->getKey()))" wire:confirm="Hapus data ini? Tindakan ini tidak bisa dibatalkan." class="btn-secondary btn-sm text-rose-600">Hapus</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="py-10 text-center text-slate-500">Belum ada data.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $rows->links() }}</div>
    </div>

    <x-modal :show="$showForm" :title="$editingId !== null ? 'Ubah data' : 'Tambah data'" close="$set('showForm', false)">
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            @foreach ($fields as $key => $field)
                @php $type = $field['type'] ?? 'text'; @endphp
                <div class="{{ ($field['span'] ?? 1) === 2 || in_array($type, ['textarea', 'multiselect'], true) ? 'sm:col-span-2' : '' }}">
                    @if ($type === 'checkbox')
                        <label class="mt-6 flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="form.{{ $key }}" class="rounded border-slate-300"> {{ $field['label'] }}
                        </label>
                    @else
                        <label class="label" for="f-{{ $key }}">{{ $field['label'] }}</label>
                        @if ($type === 'select')
                            <select id="f-{{ $key }}" wire:model="form.{{ $key }}" class="input">
                                <option value="">— Pilih —</option>
                                @foreach ($field['options'] ?? [] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @elseif ($type === 'multiselect')
                            <div class="max-h-44 overflow-y-auto rounded-lg border border-slate-300 p-2">
                                @forelse ($field['options'] ?? [] as $value => $label)
                                    <label class="flex items-center gap-2 rounded px-2 py-1 text-sm hover:bg-slate-50">
                                        <input type="checkbox" value="{{ $value }}" wire:model="form.{{ $key }}" class="rounded border-slate-300"> {{ $label }}
                                    </label>
                                @empty
                                    <p class="px-2 py-1 text-sm text-slate-500">Belum ada pilihan.</p>
                                @endforelse
                            </div>
                        @elseif ($type === 'textarea')
                            <textarea id="f-{{ $key }}" wire:model="form.{{ $key }}" rows="3" class="input"></textarea>
                        @else
                            <input id="f-{{ $key }}" type="{{ $type }}" wire:model="form.{{ $key }}" class="input" @if ($type === 'number') step="any" @endif>
                        @endif
                    @endif
                    @if (! empty($field['hint']))
                        <p class="mt-1 text-xs text-slate-500">{{ $field['hint'] }}</p>
                    @endif
                    @error('form.'.$key) <p class="error">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <div class="flex justify-end gap-2 sm:col-span-2">
                <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan</button>
            </div>
        </form>
    </x-modal>
</div>
