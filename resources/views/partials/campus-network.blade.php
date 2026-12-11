@php($net = config('jaringan'))
<div class="bg-[#141a3f] text-[13px] text-[#c4c9ea]">
    <div class="mx-auto flex max-w-6xl items-center gap-4 overflow-x-auto whitespace-nowrap px-5 py-2">
        <a href="{{ $net['portal'] }}" class="font-semibold text-white hover:text-[#f2b63d]">&larr; Portal {{ \App\Support\CampusInfo::get()['name'] }}</a>
        <span class="h-3 w-px shrink-0 bg-white/20" aria-hidden="true"></span>
        <nav aria-label="Aplikasi kampus" class="flex items-center gap-4">
            @foreach ($net['apps'] as $key => [$label, $url])
                @if ($key === $net['current'])
                    <span aria-current="page" class="font-semibold text-[#f2b63d]">{{ $label }}</span>
                @else
                    <a href="{{ $url }}" class="hover:text-white">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
    </div>
</div>
