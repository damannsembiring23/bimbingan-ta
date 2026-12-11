<?php

namespace App\Livewire\Layout;

use App\Support\AppSearch;
use App\Support\Navigation;
use Livewire\Component;

/**
 * Pencarian cepat di navbar (Ctrl + K atau /): data utama aplikasi (lihat AppSearch)
 * dan lompat ke menu mana pun.
 */
class GlobalSearch extends Component
{
    public string $q = '';

    public function render()
    {
        $term = trim($this->q);
        $user = auth()->user();

        // Hasil data khusus aplikasi (mis. pendaftar, mahasiswa), bentuk: [label, sub, url].
        $records = mb_strlen($term) >= 2 ? AppSearch::search($user, $term) : collect();

        $menus = collect(Navigation::visibleFor($user))
            ->flatMap(fn ($items, $section) => collect($items)->map(fn ($item) => $item + ['section' => $section]))
            ->filter(fn ($item) => $term === '' || str_contains(mb_strtolower($item['label']), mb_strtolower($term)))
            ->take($term === '' ? 6 : 5)
            ->values();

        return view('livewire.layout.global-search', [
            'records' => $records,
            'menus' => $menus,
            'term' => $term,
        ]);
    }
}
