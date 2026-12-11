@props(['status'])

{{-- Badge untuk enum yang punya label() dan color(). --}}
<span {{ $attributes->merge(['class' => 'badge '.(method_exists($status, 'color') ? $status->color() : 'bg-slate-100 text-slate-700')]) }}>
    {{ $status->label() }}
</span>
