<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLogIndex extends Component
{
    use WithPagination;

    public string $event = '';

    public string $model = '';

    public string $userId = '';

    public string $from = '';

    public string $to = '';

    public ?int $detailId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('audit.view'), 403);
        $this->from = now()->subDays(7)->toDateString();
        $this->to = now()->toDateString();
    }

    public function updating(string $name): void
    {
        if (in_array($name, ['event', 'model', 'userId', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function show(int $id): void
    {
        $this->detailId = $id;
    }

    public function render()
    {
        $logs = AuditLog::with('user')
            ->when($this->event, fn ($q) => $q->where('event', $this->event))
            ->when($this->model, fn ($q) => $q->where('auditable_type', $this->model))
            ->when($this->userId, fn ($q) => $q->where('user_id', $this->userId))
            ->when($this->from, fn ($q) => $q->where('created_at', '>=', $this->from.' 00:00:00'))
            ->when($this->to, fn ($q) => $q->where('created_at', '<=', $this->to.' 23:59:59'))
            ->latest('id')
            ->paginate(25);

        return view('livewire.admin.audit-log-index', [
            'logs' => $logs,
            'models' => AuditLog::query()->distinct()->orderBy('auditable_type')->pluck('auditable_type'),
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'detail' => $this->detailId ? AuditLog::with('user')->find($this->detailId) : null,
        ])->layout('components.layouts.app')->title('Audit Log');
    }
}
