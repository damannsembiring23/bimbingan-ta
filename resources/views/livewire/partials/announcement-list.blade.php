<div class="card self-start">
    <div class="border-b border-slate-200 px-5 py-3 font-semibold">Pengumuman</div>
    <ul class="divide-y divide-slate-100">
        @forelse ($announcements as $a)
            <li class="px-5 py-3">
                <a href="{{ route('public.announcement', $a) }}" target="_blank" class="font-medium text-slate-900 hover:text-indigo-700">{{ $a->title }}</a>
                <div class="text-xs text-slate-500">{{ \App\Models\Announcement::CATEGORIES[$a->category] ?? '' }} · {{ $a->published_at->translatedFormat('j M Y') }}</div>
            </li>
        @empty
            <li class="px-5 py-6 text-sm text-slate-500">Belum ada pengumuman.</li>
        @endforelse
    </ul>
</div>
