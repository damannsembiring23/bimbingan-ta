@props(['label', 'value', 'hint' => null, 'icon' => null])

<div class="card card-body flex items-start gap-4">
    @if ($icon)
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><x-icon :name="$icon" class="h-5 w-5" /></span>
    @endif
    <div class="@container min-w-0 flex-1">
        <div class="text-sm text-slate-500">{{ $label }}</div>
        <div class="mt-0.5 whitespace-nowrap text-[length:min(1.5rem,10.5cqi)] font-semibold leading-tight tabular-nums text-slate-900">{{ is_string($value) ? str_replace('Rp ', "Rp\u{00A0}", $value) : $value }}</div>
        @if ($hint)
            <div class="mt-0.5 text-xs text-slate-500">{{ $hint }}</div>
        @endif
    </div>
</div>
