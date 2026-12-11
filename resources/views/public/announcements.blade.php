@use('App\Models\Announcement')
<x-layouts.public title="Pengumuman" description="Pengumuman akademik, keuangan, dan kampus.">
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto max-w-6xl px-5 py-14">
            <h1 class="font-display text-4xl font-semibold tracking-tight sm:text-5xl">Pengumuman</h1>
            <nav class="mt-6 flex flex-wrap gap-2" aria-label="Kategori">
                <a href="{{ route('public.announcements') }}" class="rounded-full px-4 py-1.5 text-sm font-medium {{ ! $category ? 'bg-[#f2b63d] text-[#1c2554]' : 'bg-white/10 text-white hover:bg-white/20' }}">Semua</a>
                @foreach (Announcement::CATEGORIES as $key => $label)
                    <a href="{{ route('public.announcements', ['kategori' => $key]) }}" class="rounded-full px-4 py-1.5 text-sm font-medium {{ $category === $key ? 'bg-[#f2b63d] text-[#1c2554]' : 'bg-white/10 text-white hover:bg-white/20' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </section>
    <div class="mx-auto max-w-4xl px-5 py-14">
        <ul class="divide-y divide-[#d9dcf2] border-y border-[#d9dcf2]">
            @forelse ($items as $a)
                <li>
                    <a href="{{ route('public.announcement', $a) }}" class="group block py-6">
                        <div class="text-sm text-[#6b7280]">{{ $a->published_at->translatedFormat('j F Y') }} · {{ Announcement::CATEGORIES[$a->category] ?? '' }}</div>
                        <h2 class="mt-1 font-display text-2xl font-semibold text-[#1c2554] group-hover:text-[#3730a3]">{{ $a->title }}</h2>
                        <p class="mt-2 leading-relaxed text-[#4b5563]">{{ \Illuminate\Support\Str::limit(preg_split('/\R/', trim($a->body))[0], 200) }}</p>
                    </a>
                </li>
            @empty
                <li class="py-10 text-[#4b5563]">Belum ada pengumuman di kategori ini.</li>
            @endforelse
        </ul>
        <div class="mt-8">{{ $items->links() }}</div>
    </div>
</x-layouts.public>
