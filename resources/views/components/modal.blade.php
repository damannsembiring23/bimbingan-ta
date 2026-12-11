@props(['show' => false, 'title' => '', 'maxWidth' => 'max-w-2xl', 'close' => null])

{{-- Modal sederhana yang dikendalikan properti Livewire. Contoh:
     <x-modal :show="$showForm" title="Tambah" close="$set('showForm', false)"> ... </x-modal> --}}
@if ($show)
    <div class="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto bg-black/40 p-4 sm:p-10">
        <div class="card w-full {{ $maxWidth }}" @if ($close) @keydown.escape.window="$wire.{{ $close }}" @endif>
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h3 class="text-base font-semibold">{{ $title }}</h3>
                @if ($close)
                    <button type="button" wire:click="{{ $close }}" class="text-slate-500 hover:text-slate-600" aria-label="Tutup">&times;</button>
                @endif
            </div>
            <div class="card-body">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
