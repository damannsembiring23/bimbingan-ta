<x-layouts.public>
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto grid max-w-6xl gap-12 px-5 py-16 lg:grid-cols-[1.2fr_1fr] lg:py-20">
            <div>
                <p class="text-[#cfd4f2]">{{ $campus['name'] }}</p>
                <h1 class="mt-2 font-display text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">{{ config('kampus.app_title') }}</h1>
                @if (config('kampus.app_tagline'))
                    <p class="mt-6 max-w-xl text-lg leading-relaxed text-[#cfd4f2]">{{ config('kampus.app_tagline') }}</p>
                @endif
                <div class="mt-9 flex flex-wrap gap-3">
                    @foreach (\App\Support\PublicNav::cta() as $i => [$label, $href])
                        <a href="{{ $href }}" class="{{ $i === 0 ? 'bg-[#f2b63d] text-[#1c2554] hover:bg-[#ffd27a]' : 'border-2 border-white/40 text-white hover:border-white hover:bg-white/5' }} inline-flex items-center gap-2 rounded-full px-6 py-3 font-semibold">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            @includeIf('public.partials.home-aside')
        </div>
    </section>

    @includeIf('public.partials.home-main')

    <section class="border-t border-[#d9dcf2] bg-[#f7f8fe]">
        <div class="mx-auto max-w-6xl px-5 py-16">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="font-display text-3xl font-semibold tracking-tight text-[#1c2554]">Pengumuman terbaru</h2>
                <a href="{{ route('public.announcements') }}" class="font-semibold text-[#3730a3] underline decoration-[#f2b63d] decoration-2 underline-offset-4 hover:text-[#1c2554]">Semua pengumuman</a>
            </div>
            <ul class="mt-8 divide-y divide-[#d9dcf2] border-y border-[#d9dcf2]">
                @forelse ($announcements as $a)
                    <li>
                        <a href="{{ route('public.announcement', $a) }}" class="group grid gap-1 py-5 sm:grid-cols-[10rem_1fr] sm:gap-6">
                            <span class="text-sm tabular-nums text-[#6b7280]">{{ $a->published_at->translatedFormat('j F Y') }}</span>
                            <span>
                                <span class="font-display text-xl font-semibold text-[#1c2554] group-hover:text-[#3730a3]">{{ $a->title }}</span>
                                <span class="mt-1 block text-[#4b5563]">{{ \Illuminate\Support\Str::limit(preg_split('/\R/', trim($a->body))[0], 150) }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="py-6 text-[#4b5563]">Belum ada pengumuman.</li>
                @endforelse
            </ul>
        </div>
    </section>
</x-layouts.public>
