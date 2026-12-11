<div>
    <x-page-header title="Peran & Izin" subtitle="Atur menu dan aksi yang boleh dilakukan setiap peran. Perubahan berlaku saat pengguna memuat halaman berikutnya." />

    <div class="grid gap-6 lg:grid-cols-[18rem_1fr]">
        <div class="card">
            <ul class="divide-y divide-slate-100">
                @foreach ($roles as $role)
                    <li>
                        <button type="button" wire:click="selectRole({{ $role->id }})"
                                class="flex w-full items-center justify-between px-4 py-3 text-left text-sm {{ $roleId === $role->id ? 'bg-indigo-50 font-semibold text-indigo-900' : 'hover:bg-slate-50' }}">
                            <span>{{ $role->name }}</span>
                            <span class="text-xs text-slate-500">{{ $role->users_count }} pengguna</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <form wire:submit="createRole" class="border-t border-slate-200 p-4">
                <label class="label" for="newRole">Peran baru</label>
                <div class="flex gap-2">
                    <input id="newRole" wire:model="newRole" class="input" placeholder="mis. radiografer">
                    <button class="btn-secondary" type="submit">Tambah</button>
                </div>
                @error('newRole') <p class="error">{{ $message }}</p> @enderror
            </form>
        </div>

        <div class="card card-body">
            @if (! $current)
                <p class="text-sm text-slate-500">Pilih peran di sebelah kiri.</p>
            @elseif ($current->name === 'super-admin')
                <p class="text-sm text-slate-600"><strong>super-admin</strong> otomatis memiliki semua izin dan tidak bisa dibatasi.</p>
            @else
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold">Izin untuk peran: {{ $current->name }}</h3>
                    <button type="button" wire:click="save" class="btn-primary">Simpan izin</button>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($permissions as $group => $items)
                        <div class="rounded-lg border border-slate-200 p-3">
                            <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $group }}</div>
                            @foreach ($items as $permission)
                                <label class="flex items-start gap-2 py-1 text-sm">
                                    <input type="checkbox" value="{{ $permission->name }}" wire:model="selected" class="mt-0.5 rounded border-slate-300">
                                    <span>
                                        <span class="font-mono text-xs">{{ $permission->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ $labels[$permission->name] ?? '' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
