<?php

namespace App\Livewire;

use App\Models\Announcement;
use App\Support\AppDashboard;
use Livewire\Component;

/** Dashboard bersama; isi khusus peran ada di AppDashboard + view dashboard/app. */
class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        abort_unless($user->can('dashboard.view'), 403);

        return view('livewire.dashboard', [
            'app' => AppDashboard::data($user),
            'announcements' => Announcement::published()->latest('published_at')->take(4)->get(),
        ])->layout('components.layouts.app')->title('Dashboard');
    }
}
