<div>
    <x-page-header title="Profil Kampus" subtitle="Dipakai di kop KRS, KHS, transkrip, struk UKT, dan website kampus." />

    <form wire:submit="save" class="card card-body max-w-2xl space-y-4">
        @foreach ($fields as $key => $label)
            <div>
                <label class="label" for="s-{{ $key }}">{{ $label }}</label>
                @if (in_array($key, ['campus_address', 'campus_about'], true))
                    <textarea id="s-{{ $key }}" wire:model="form.{{ $key }}" rows="2" class="input"></textarea>
                @else
                    <input id="s-{{ $key }}" wire:model="form.{{ $key }}" class="input">
                @endif
                @error('form.'.$key) <p class="error">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <div class="flex justify-end">
            <button type="submit" class="btn-primary">Simpan</button>
        </div>
    </form>
</div>
