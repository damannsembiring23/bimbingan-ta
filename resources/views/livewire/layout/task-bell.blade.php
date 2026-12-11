<div wire:poll.30s.visible x-data="{ open: false }" class="relative">
    <button type="button" @click="open = ! open" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700"
            aria-label="Pekerjaan menunggu{{ $total ? ": {$total}" : '' }}">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($total > 0)
            <span class="absolute right-1 top-1 min-w-4 rounded-full bg-rose-500 px-1 text-center text-[10px] font-bold leading-4 text-white">{{ $total > 99 ? '99+' : $total }}</span>
        @endif
    </button>
    <div x-show="open" x-cloak @click.outside="open = false" x-transition.origin.top.right
         class="absolute right-0 z-30 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Pekerjaan menunggu</div>
        @forelse ($tasks as $task)
            <a href="{{ route($task['route']) }}" class="flex items-center gap-3 px-4 py-3 text-sm hover:bg-slate-50">
                <span class="flex h-9 min-w-9 items-center justify-center rounded-lg bg-amber-100 px-2 font-bold text-amber-800">{{ $task['count'] }}</span>
                <span class="flex-1 text-slate-700">{{ ucfirst($task['label']) }}</span>
                <x-icon name="chevron-right" class="h-4 w-4 text-slate-400" />
            </a>
        @empty
            <div class="flex flex-col items-center gap-2 px-4 py-8 text-center text-sm text-slate-500">
                <x-icon name="check" class="h-8 w-8 text-emerald-500" />
                Semua pekerjaan sudah selesai.
            </div>
        @endforelse
    </div>
</div>
