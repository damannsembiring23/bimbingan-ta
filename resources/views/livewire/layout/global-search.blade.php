<div x-data="{ open: false }"
     @open-search.window="open = true; $nextTick(() => document.getElementById('gs-input')?.focus())"
     @keydown.window.ctrl.k.prevent="open = true; $nextTick(() => document.getElementById('gs-input')?.focus())"
     @keydown.window.meta.k.prevent="open = true; $nextTick(() => document.getElementById('gs-input')?.focus())"
     @keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && ! $event.target.isContentEditable) { $event.preventDefault(); open = true; $nextTick(() => document.getElementById('gs-input')?.focus()) }"
     @keydown.escape.window="open = false">

    {{-- Tombol pemicu di navbar --}}
    <button type="button" @click="open = true; $nextTick(() => document.getElementById('gs-input')?.focus())"
            class="flex w-full items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500 hover:border-slate-300 hover:bg-white sm:w-72"
            aria-label="Cari">
        <x-icon name="search" class="h-4 w-4" />
        <span class="flex-1 truncate whitespace-nowrap text-left"><span class="sm:hidden">Cari…</span><span class="hidden sm:inline">{{ \App\Support\AppSearch::placeholder() }}</span></span>
        <kbd class="hidden rounded border border-slate-300 bg-white px-1.5 text-[11px] font-medium text-slate-500 md:block">Ctrl K</kbd>
    </button>

    {{-- Jendela pencarian, dipindah ke <body> supaya menutupi seluruh layar --}}
    @teleport('body')
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-start justify-center bg-slate-900/40 p-4 pt-[10vh]" @click.self="open = false">
        <div class="w-full max-w-xl overflow-hidden rounded-xl bg-white shadow-2xl" @click.outside="open = false" role="dialog" aria-label="Pencarian cepat">
            <div class="flex items-center gap-3 border-b border-slate-200 px-4">
                <x-icon name="search" class="h-5 w-5 text-slate-400" />
                <input id="gs-input" wire:model.live.debounce.250ms="q" type="search" autocomplete="off"
                       placeholder="Ketik nama, nomor, atau nama menu"
                       class="h-14 flex-1 border-0 bg-transparent text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0 focus-visible:outline-none [&::-webkit-search-cancel-button]:hidden"
                       @keydown.enter.prevent="document.getElementById('gs-results').querySelector('a')?.click()"
                       @keydown.down.prevent="document.getElementById('gs-results').querySelector('a')?.focus()">
                <div wire:loading class="h-4 w-4 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent"></div>
                <button type="button" @click="open = false" class="rounded p-1 text-slate-400 hover:text-slate-600" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
            </div>

            <div id="gs-results" class="max-h-[60vh] overflow-y-auto p-2"
                 @keydown.down.prevent="($event.target.closest('li')?.nextElementSibling?.querySelector('a') ?? $event.target.closest('section')?.nextElementSibling?.querySelector('a'))?.focus()"
                 @keydown.up.prevent="($event.target.closest('li')?.previousElementSibling?.querySelector('a') ?? document.getElementById('gs-input')).focus()">
                @if ($records->isNotEmpty())
                    <section>
                        <div class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ \App\Support\AppSearch::label() }}</div>
                        <ul>
                            @foreach ($records as $record)
                                <li>
                                    <a href="{{ $record['url'] }}" class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-indigo-800"><x-icon name="user" class="h-4 w-4" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-slate-900">{{ $record['label'] }}</span>
                                            <span class="block text-xs text-slate-500">{{ $record['sub'] }}</span>
                                        </span>
                                        <x-icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($menus->isNotEmpty())
                    <section>
                        <div class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $term === '' ? 'Menu' : 'Buka menu' }}</div>
                        <ul>
                            @foreach ($menus as $menu)
                                <li>
                                    <a href="{{ route($menu['route']) }}" @if (! empty($menu['blank'])) target="_blank" rel="noopener" @endif
                                       class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-indigo-50 focus:bg-indigo-50 focus:outline-none">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$menu['icon']" class="h-4 w-4" /></span>
                                        <span class="flex-1 text-sm text-slate-800">{{ $menu['label'] }}</span>
                                        <span class="text-xs text-slate-500">{{ $menu['section'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($term !== '' && $records->isEmpty() && $menus->isEmpty())
                    <div class="px-3 py-8 text-center text-sm text-slate-500">
                        Tidak ada data atau menu yang cocok dengan “{{ $term }}”.
                    </div>
                @elseif ($term !== '' && mb_strlen($term) < 2)
                    <div class="px-3 py-2 text-xs text-slate-500">Ketik minimal 2 huruf untuk mencari.</div>
                @endif
            </div>

            <div class="flex items-center gap-4 border-t border-slate-100 bg-slate-50 px-4 py-2 text-[11px] text-slate-500">
                <span><kbd class="rounded border border-slate-300 bg-white px-1">Enter</kbd> buka</span>
                <span><kbd class="rounded border border-slate-300 bg-white px-1">↑</kbd> <kbd class="rounded border border-slate-300 bg-white px-1">↓</kbd> pilih</span>
                <span><kbd class="rounded border border-slate-300 bg-white px-1">Esc</kbd> tutup</span>
            </div>
        </div>
    </div>
    @endteleport
</div>
