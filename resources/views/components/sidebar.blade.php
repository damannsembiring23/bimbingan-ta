@use('App\Support\Navigation')
@use('App\Support\WorkCounts')
@php
    $sections = Navigation::visibleFor(auth()->user());
    $counts = WorkCounts::for(auth()->user());
@endphp

{{-- Menu tampil sesuai izin pengguna. Daftar menu ada di app/Support/Navigation.php. --}}
<nav class="space-y-4 px-3 py-4" aria-label="Menu utama" x-init="if (window.innerWidth >= 1024) $nextTick(() => $el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest' }))">
    @foreach ($sections as $section => $items)
        @php
            $sectionKey = \Illuminate\Support\Str::slug($section);
            $hasActive = collect($items)->contains(fn ($item) => Navigation::isActive($item));
            $sectionCount = collect($items)->sum(fn ($item) => $counts[$item['badge'] ?? ''] ?? 0);
        @endphp
        <div x-data="{ open: {{ $hasActive ? 'true' : "JSON.parse(localStorage.getItem('nav.{$sectionKey}') ?? 'true')" }} }"
             x-init="$watch('open', v => { try { localStorage.setItem('nav.{{ $sectionKey }}', v) } catch (e) {} })">
            <button type="button" @click="open = ! open" x-show="! compact"
                    class="flex w-full items-center justify-between rounded-md px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-indigo-300 hover:text-white"
                    :aria-expanded="open">
                <span>{{ $section }}</span>
                <span class="flex items-center gap-1.5">
                    @if ($sectionCount > 0)
                        <span x-show="! open" class="rounded-full bg-amber-400 px-1.5 text-[10px] font-bold text-indigo-950">{{ $sectionCount }}</span>
                    @endif
                    <x-icon name="chevron-down" class="h-3.5 w-3.5 transition-transform" x-bind:class="open ? '' : '-rotate-90'" />
                </span>
            </button>
            <div x-show="compact" class="mx-3 my-2 border-t border-indigo-800"></div>

            <ul class="mt-1 space-y-0.5" x-show="open || compact" x-collapse.duration.150ms>
                @foreach ($items as $item)
                    @php
                        $active = Navigation::isActive($item);
                        $count = $counts[$item['badge'] ?? ''] ?? 0;
                    @endphp
                    <li>
                        <a href="{{ route($item['route']) }}" @if (! empty($item['blank'])) target="_blank" rel="noopener" @endif
                           title="{{ $item['label'] }}{{ $count ? " ({$count})" : '' }}"
                           @if ($active) aria-current="page" @endif
                           class="group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition
                                  {{ $active ? 'bg-white/10 font-medium text-white shadow-[inset_3px_0_0_0_#fbbf24]' : 'text-indigo-100 hover:bg-white/5 hover:text-white' }}"
                           :class="compact ? 'justify-center px-0' : ''">
                            <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $active ? 'text-amber-300' : 'text-indigo-300 group-hover:text-indigo-100' }}" />
                            <span class="flex-1 truncate" x-show="! compact">{{ $item['label'] }}</span>
                            @if (! empty($item['blank']))
                                <x-icon name="external" class="h-3.5 w-3.5 text-indigo-400" x-show="! compact" />
                            @endif
                            @if ($count > 0)
                                <span x-show="! compact" class="min-w-5 rounded-full bg-amber-400 px-1.5 text-center text-[11px] font-bold leading-5 text-indigo-950">{{ $count > 99 ? '99+' : $count }}</span>
                                <span x-show="compact" class="absolute right-2 top-1.5 h-2 w-2 rounded-full bg-amber-400 ring-2 ring-indigo-900"></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
