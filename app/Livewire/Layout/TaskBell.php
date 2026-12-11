<?php

namespace App\Livewire\Layout;

use App\Support\WorkCounts;
use Livewire\Component;

/** Lonceng di navbar: daftar pekerjaan yang menunggu sesuai peran, diperbarui tiap 30 detik. */
class TaskBell extends Component
{
    public function render()
    {
        $tasks = WorkCounts::tasks(auth()->user());

        return view('livewire.layout.task-bell', [
            'tasks' => $tasks,
            'total' => array_sum(array_column($tasks, 'count')),
        ]);
    }
}
