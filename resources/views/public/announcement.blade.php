@use('App\Models\Announcement')
@php $summary = \Illuminate\Support\Str::limit(preg_split('/\R/', trim($a->body))[0], 155); @endphp
<x-layouts.public :title="$a->title" :description="$summary">
    <article class="mx-auto max-w-3xl px-5 py-14">
        <a href="{{ route('public.announcements') }}" class="text-sm font-medium text-[#3730a3] hover:underline">Pengumuman</a>
        <h1 class="mt-3 font-display text-4xl font-semibold leading-tight tracking-tight text-[#1c2554]">{{ $a->title }}</h1>
        <div class="mt-3 text-[#6b7280]">{{ $a->published_at->translatedFormat('l, j F Y') }} · {{ Announcement::CATEGORIES[$a->category] ?? '' }}</div>
        <div class="mt-8 space-y-5 text-lg leading-relaxed text-[#1f2a37]">
            @foreach (preg_split("/\R{2,}/", trim($a->body)) as $paragraph)
                <p>{!! nl2br(e($paragraph)) !!}</p>
            @endforeach
        </div>
    </article>
    @if ($others->isNotEmpty())
        <aside class="border-t border-[#d9dcf2] bg-[#f7f8fe]">
            <div class="mx-auto max-w-3xl px-5 py-12">
                <h2 class="font-display text-xl font-semibold text-[#1c2554]">Pengumuman lain</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($others as $o)
                        <li><a href="{{ route('public.announcement', $o) }}" class="font-medium text-[#3730a3] hover:underline">{{ $o->title }}</a> <span class="text-sm text-[#6b7280]">· {{ $o->published_at->translatedFormat('j M Y') }}</span></li>
                    @endforeach
                </ul>
            </div>
        </aside>
    @endif
</x-layouts.public>
