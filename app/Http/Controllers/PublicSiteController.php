<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Support\CampusInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Halaman publik bersama: beranda aplikasi, pengumuman, sitemap. */
class PublicSiteController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'campus' => CampusInfo::get(),
            'announcements' => Announcement::published()->latest('published_at')->take(4)->get(),
        ]);
    }

    public function announcements(Request $request)
    {
        $category = array_key_exists($request->query('kategori', ''), Announcement::CATEGORIES) ? $request->query('kategori') : null;

        return view('public.announcements', [
            'campus' => CampusInfo::get(),
            'category' => $category,
            'items' => Announcement::published()->when($category, fn ($q) => $q->where('category', $category))
                ->latest('published_at')->paginate(10)->withQueryString(),
        ]);
    }

    public function announcement(Announcement $announcement)
    {
        abort_unless($announcement->is_published && $announcement->published_at <= now(), 404);

        return view('public.announcement', [
            'campus' => CampusInfo::get(),
            'a' => $announcement,
            'others' => Announcement::published()->whereKeyNot($announcement->id)->latest('published_at')->take(3)->get(),
        ]);
    }

    public function sitemap(): Response
    {
        $urls = collect([route('public.home'), route('public.announcements')])
            ->merge(\App\Support\PublicNav::sitemap())
            ->merge(Announcement::published()->latest('published_at')->take(100)->get()->map(fn ($a) => route('public.announcement', $a)));

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }
}
