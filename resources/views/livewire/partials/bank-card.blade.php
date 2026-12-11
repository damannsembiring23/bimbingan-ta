{{-- Kartu rekening resmi kampus. Butuh: $bank, $amount --}}
@use('App\Support\Format')
@if (filled($bank['account']))
    <div class="rounded-xl bg-indigo-950 p-4 text-white" x-data="{ copied: false }">
        <div class="text-xs text-indigo-200">Transfer ke</div>
        <div class="mt-0.5 font-semibold">{{ $bank['name'] }}</div>
        <div class="mt-2 flex items-center justify-between gap-3">
            <span class="font-mono text-2xl font-bold tracking-wide">{{ $bank['account'] }}</span>
            <button type="button" class="rounded-md bg-white/10 px-2.5 py-1 text-xs font-medium hover:bg-white/20"
                    @click="navigator.clipboard?.writeText('{{ preg_replace('/\D/', '', $bank['account']) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                    x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
        </div>
        <div class="mt-1 text-sm text-indigo-100">a.n. {{ $bank['holder'] }}</div>
        <div class="mt-3 border-t border-white/10 pt-2 text-sm">Nominal: <strong class="tabular-nums">{{ Format::rupiah($amount) }}</strong></div>
    </div>
@else
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
        Rekening kampus belum diisi.
        @can('settings.manage')<a href="{{ route('admin.settings') }}" class="font-semibold underline">Isi di Profil Kampus</a>.@endcan
    </div>
@endif
