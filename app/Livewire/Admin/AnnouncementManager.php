<?php

namespace App\Livewire\Admin;

use App\Livewire\Core\ResourceManager;
use App\Models\Announcement;

class AnnouncementManager extends ResourceManager
{
    protected function model(): string
    {
        return Announcement::class;
    }

    protected function heading(): string
    {
        return 'Pengumuman';
    }

    protected function subheading(): ?string
    {
        return 'Pengumuman yang diterbitkan tampil di website kampus dan dashboard mahasiswa.';
    }

    protected function permission(): string
    {
        return 'announcements.manage';
    }

    protected function searchable(): array
    {
        return ['title'];
    }

    protected function defaultSort(): string
    {
        return 'published_at';
    }

    public function mount(): void
    {
        parent::mount();
        $this->sortDirection = 'desc';
    }

    protected function columns(): array
    {
        return [
            'title' => ['label' => 'Judul'],
            'category' => ['label' => 'Kategori'],
            'published_at' => ['label' => 'Terbit'],
            'is_published' => ['label' => 'Status', 'format' => 'bool'],
        ];
    }

    public function cell(\Illuminate\Database\Eloquent\Model $row, string $key, array $column): string
    {
        return match ($key) {
            'category' => Announcement::CATEGORIES[$row->category] ?? $row->category,
            'is_published' => $row->is_published ? 'Terbit' : 'Draf',
            default => parent::cell($row, $key, $column),
        };
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Judul', 'rules' => ['required', 'string', 'max:200'], 'span' => 2],
            'category' => ['label' => 'Kategori', 'type' => 'select', 'options' => Announcement::CATEGORIES, 'default' => 'akademik', 'rules' => ['required', 'in:'.implode(',', array_keys(Announcement::CATEGORIES))]],
            'is_published' => ['label' => 'Terbitkan sekarang', 'type' => 'checkbox', 'rules' => ['boolean']],
            'body' => ['label' => 'Isi', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:10000'], 'hint' => 'Pisahkan paragraf dengan baris kosong.'],
        ];
    }

    protected function beforeSave(array $data): array
    {
        if ($this->editingId === null) {
            $data['author_id'] = auth()->id();
        }

        return $data;
    }
}
