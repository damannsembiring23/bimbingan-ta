{{-- Panel QRIS. Butuh: $qris, $qrSvg, $gatewayMode, $outstanding, $payerLabel --}}
@use('App\Support\Format')
@if ($qris && $qris->isPending())
    <div wire:poll.3s="checkQris" class="text-center">
        <div class="mx-auto inline-block rounded-xl border border-slate-200 bg-white p-3 [&_svg]:h-60 [&_svg]:w-60">{!! $qrSvg !!}</div>
        <div class="mt-2 text-2xl font-bold tabular-nums">{{ Format::rupiah($qris->amount) }}</div>
        <div class="mt-1 flex items-center justify-center gap-2 text-sm text-slate-600">
            <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-70 motion-reduce:hidden"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-amber-500"></span></span>
            Menunggu pembayaran
            <span x-data="{ s: {{ $qris->secondsLeft() }} }" x-init="setInterval(() => s > 0 && s--, 1000)" class="tabular-nums text-slate-500"
                  x-text="'· ' + String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')"></span>
        </div>
        <p class="mt-2 text-xs text-slate-500">Pindai dengan aplikasi bank atau dompet digital apa pun yang mendukung QRIS. Status diperiksa otomatis dan bukti bayar tercetak begitu pembayaran masuk.</p>
    </div>

    @if ($qris->mode === 'simulation')
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
            <strong>Mode simulasi.</strong> QR ini tidak memotong saldo siapa pun.
            <button type="button" wire:click="simulateQris" class="btn-primary btn-sm mt-2 w-full">Simulasikan pembayaran berhasil</button>
        </div>
    @elseif ($qris->mode === 'sandbox' && $qris->qr_url)
        <div class="rounded-lg border border-sky-200 bg-sky-50 p-3 text-xs text-sky-900">
            <strong>Sandbox Midtrans.</strong> Salin URL QR ini ke
            <a href="{{ config('payment.midtrans.simulator_url') }}" target="_blank" rel="noopener" class="font-semibold underline">simulator QRIS</a>, lalu bayar.
            <input readonly value="{{ $qris->qr_url }}" class="input mt-2 text-xs" onclick="this.select()">
        </div>
    @endif

    <button type="button" wire:click="cancelQris" wire:confirm="Batalkan QR ini? QR ini tidak bisa dipakai lagi." class="btn-secondary w-full">Batalkan QR</button>
@else
    @if ($qris && in_array($qris->status->value, ['expired', 'failed', 'cancelled'], true))
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
            QR terakhir {{ mb_strtolower($qris->status->label()) }}.
            {{ $qris->gateway_response['system_note'] ?? 'Buat QR baru untuk membayar dengan QRIS.' }}
        </div>
    @endif
    <button type="button" wire:click="startQris" class="btn-primary w-full py-3 text-base">
        Tampilkan QR {{ Format::rupiah($outstanding) }}
    </button>
    <p class="text-xs text-slate-500">
        QR khusus untuk tagihan ini dengan nominal sudah terisi, berlaku {{ config('payment.qris_expiry_minutes') }} menit.
        @if ($gatewayMode === 'simulation') Saat ini berjalan di <strong>mode simulasi</strong>. @endif
    </p>
@endif
