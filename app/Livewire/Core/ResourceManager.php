<?php

namespace App\Livewire\Core;

use App\Support\Format;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Komponen CRUD generik milik Core Starter Kit.
 *
 * Halaman master data cukup menurunkan kelas ini dan mendeskripsikan kolom tabel serta
 * field form-nya. Pencarian, urutan, paginasi, validasi, modal form, dan hapus sudah
 * ditangani di sini, sehingga pola yang sama bisa dipakai ulang di ERP, SIAKAD, HRIS, dll.
 */
abstract class ResourceManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $sortField = '';

    public string $sortDirection = 'asc';

    public int $perPage = 15;

    public bool $showForm = false;

    public string|int|null $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function heading(): string;

    /**
     * Kolom tabel. Kunci boleh bertitik untuk relasi (mis. "polyclinic.name").
     *
     * @return array<string, array{label: string, format?: string, sortable?: bool}>
     */
    abstract protected function columns(): array;

    /**
     * Field form.
     *
     * @return array<string, array{label: string, type?: string, rules?: mixed, options?: array<string|int, string>, default?: mixed, hint?: string, span?: int}>
     */
    abstract protected function fields(): array;

    /** View berisi filter tambahan di samping kotak cari (opsional). */
    protected function toolbar(): ?string
    {
        return null;
    }

    protected function subheading(): ?string
    {
        return null;
    }

    /** @return array<int, string> */
    protected function searchable(): array
    {
        return ['name'];
    }

    /**
     * Relasi yang di-eager-load untuk tabel.
     * (Sengaja tidak bernama with(): Livewire memakai nama itu untuk data view.)
     *
     * @return array<int, string>
     */
    protected function relations(): array
    {
        return [];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function permission(): string
    {
        return 'master.manage';
    }

    /** Izin untuk menambah/mengubah/menghapus. Null = sama dengan izin melihat. */
    protected function editPermission(): ?string
    {
        return null;
    }

    public function canEdit(): bool
    {
        return (bool) auth()->user()?->can($this->editPermission() ?? $this->permission());
    }

    protected function query(): Builder
    {
        return $this->scopeQuery(($this->model())::query()->with($this->relations()));
    }

    /** Batasi isi tabel (mis. filter periode). */
    protected function scopeQuery(Builder $query): Builder
    {
        return $query;
    }

    /**
     * Ubah data sebelum disimpan (mis. huruf besar untuk kode).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeSave(array $data): array
    {
        return $data;
    }

    /**
     * Dipanggil setelah data tersimpan (mis. membuat akun login, sinkron relasi lain).
     *
     * @param  array<string, mixed>  $data
     */
    protected function afterSave(Model $model, array $data, bool $created): void {}

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->sortField = $this->defaultSort();
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! $this->isSortable($field)) {
            return;
        }

        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
    }

    public function create(): void
    {
        $this->authorizeAccess();
        abort_unless($this->canEdit(), 403);
        $this->resetForm();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function edit(string|int $id): void
    {
        $this->authorizeAccess();
        abort_unless($this->canEdit(), 403);
        $model = ($this->model())::findOrFail($id);

        $this->resetValidation();
        $this->form = [];

        foreach ($this->fields() as $key => $field) {
            $value = $model->getAttribute($key);
            $type = $field['type'] ?? 'text';

            $this->form[$key] = match (true) {
                $type === 'multiselect' && empty($field['relation']) => array_map('strval', (array) $value),
                $type === 'multiselect' => $model->{$field['relation']}()->pluck($model->{$field['relation']}()->getRelated()->getQualifiedKeyName())->map(fn ($id) => (string) $id)->all(),
                $type === 'checkbox' => (bool) $value,
                $value instanceof BackedEnum => $value->value,
                $value instanceof CarbonInterface => $value->format('Y-m-d'),
                $type === 'time' && is_string($value) => substr($value, 0, 5),
                default => $value,
            };
        }

        $this->editingId = $model->getKey();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeAccess();
        abort_unless($this->canEdit(), 403);

        $rules = [];
        $attributes = [];
        foreach ($this->fields() as $key => $field) {
            $rules['form.'.$key] = $field['rules'] ?? ['nullable'];
            $attributes['form.'.$key] = mb_strtolower($field['label']);
        }

        $data = $this->validate($rules, [], $attributes)['form'] ?? [];

        foreach ($this->fields() as $key => $field) {
            if (($field['type'] ?? 'text') === 'checkbox') {
                $data[$key] = (bool) ($data[$key] ?? false);
            } elseif (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        // Field multiselect = relasi banyak-ke-banyak, disinkronkan setelah model tersimpan.
        $sync = [];
        foreach ($this->fields() as $key => $field) {
            if (($field['type'] ?? 'text') === 'multiselect' && ! empty($field['relation'])) {
                $sync[$field['relation']] = array_map('intval', (array) ($data[$key] ?? []));
                unset($data[$key]);
            }
        }

        $data = $this->beforeSave($data);

        $model = DB::transaction(function () use ($data, $sync) {
            if ($this->editingId !== null) {
                $model = ($this->model())::findOrFail($this->editingId);
                $model->update($data);
            } else {
                $model = ($this->model())::create($data);
            }

            foreach ($sync as $relation => $ids) {
                $model->{$relation}()->sync($ids);
            }

            $this->afterSave($model, $data, $this->editingId === null);

            return $model;
        });
        $message = $this->editingId !== null ? 'Perubahan disimpan.' : 'Data baru ditambahkan.';

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('notify', message: $message);
    }

    public function delete(string|int $id): void
    {
        $this->authorizeAccess();
        abort_unless($this->canEdit(), 403);

        try {
            ($this->model())::findOrFail($id)->delete();
            $this->dispatch('notify', message: 'Data dihapus.');
        } catch (QueryException) {
            $this->dispatch('notify', message: 'Data ini sudah dipakai di transaksi sehingga tidak bisa dihapus. Nonaktifkan saja.', type: 'error');
        }
    }

    /** Teks sel tabel sesuai format kolom. */
    public function cell(Model $row, string $key, array $column): string
    {
        $value = data_get($row, $key);

        return match ($column['format'] ?? null) {
            'money' => Format::rupiah($value),
            'bool' => $value ? 'Aktif' : 'Nonaktif',
            'date' => Format::date($value),
            default => match (true) {
                $value instanceof BackedEnum && method_exists($value, 'label') => $value->label(),
                $value instanceof CarbonInterface => Format::date($value),
                is_null($value) || $value === '' => '-',
                default => (string) $value,
            },
        };
    }

    public function render()
    {
        $query = $this->query();
        $term = trim($this->search);

        if ($term !== '') {
            $like = '%'.mb_strtolower($term).'%';
            $query->where(function (Builder $q) use ($like) {
                foreach ($this->searchable() as $column) {
                    if (str_contains($column, '.')) {
                        // Kolom relasi, mis. "doctor.name" → whereHas('doctor', ...)
                        $relation = substr($column, 0, strrpos($column, '.'));
                        $field = substr($column, strrpos($column, '.') + 1);
                        $q->orWhereHas($relation, fn (Builder $r) => $r->whereRaw('LOWER(CAST('.$field.' AS VARCHAR(255))) LIKE ?', [$like]));
                    } else {
                        $q->orWhereRaw('LOWER(CAST('.$column.' AS VARCHAR(255))) LIKE ?', [$like]);
                    }
                }
            });
        }

        if ($this->sortField && $this->isSortable($this->sortField)) {
            $query->orderBy($this->sortField, $this->sortDirection === 'desc' ? 'desc' : 'asc');
        }

        return view('livewire.core.resource-manager', [
            'rows' => $query->paginate($this->perPage),
            'columns' => $this->columns(),
            'fields' => $this->fields(),
            'heading' => $this->heading(),
            'subheading' => $this->subheading(),
            'toolbar' => $this->toolbar(),
        ])->layout('components.layouts.app')->title($this->heading());
    }

    public function isSortable(string $key): bool
    {
        $column = $this->columns()[$key] ?? null;

        return $column !== null && ! str_contains($key, '.') && ($column['sortable'] ?? true);
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->form = [];

        foreach ($this->fields() as $key => $field) {
            $this->form[$key] = $field['default'] ?? match ($field['type'] ?? 'text') {
                'checkbox' => false,
                'multiselect' => [],
                default => '',
            };
        }
    }

    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->can($this->permission()), 403);
    }
}
