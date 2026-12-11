<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Bukti bayar {{ $number }}</title>
    <style>
        /* Kertas thermal 80 mm (lebar cetak ±72 mm). Untuk kertas 58 mm ganti 80mm → 58mm dan 72mm → 48mm. */
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; font-family: 'Courier New', ui-monospace, monospace; font-size: 12px; line-height: 1.35; color: #000; }
        .paper { width: 72mm; margin: 12px auto; padding: 4mm 3mm 6mm; background: #fff; }
        .c { text-align: center; }
        .r { text-align: right; }
        .b { font-weight: bold; }
        .big { font-size: 15px; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .dbl { border-top: 3px double #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 0; vertical-align: top; }
        .muted { color: #333; font-size: 11px; }
        .cat { margin-top: 4px; font-weight: bold; }
        .actions { width: 72mm; margin: 0 auto 16px; display: flex; gap: 8px; font-family: system-ui, sans-serif; }
        .actions button { flex: 1; padding: 8px; border: 0; border-radius: 6px; background: #3730a3; color: #fff; font-size: 14px; cursor: pointer; }
        .actions button.sec { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        @media print {
            body { background: #fff; }
            .paper { margin: 0; width: 72mm; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
<div class="paper">
    <div class="c b big">{{ $campus['name'] }}</div>
    @if (filled($campus['address']))<div class="c muted">{{ $campus['address'] }}</div>@endif
    @if (filled($campus['phone']))<div class="c muted">Telp. {{ $campus['phone'] }}</div>@endif

    <div class="dbl"></div>
    <div class="c b">{{ $title }}</div>
    <div class="line"></div>

    <table>
        <tr><td>No.</td><td class="r">{{ $number }}</td></tr>
        @foreach ($rows as $label => $value)
            <tr><td>{{ $label }}</td><td class="r">{{ $value }}</td></tr>
        @endforeach
    </table>

    <div class="line"></div>
    @foreach ($items as [$description, $amount])
        <table><tr><td>{{ $description }}</td><td class="r">{{ number_format($amount, 0, ',', '.') }}</td></tr></table>
    @endforeach

    <div class="line"></div>
    <table><tr class="b big"><td>TOTAL</td><td class="r">{{ \App\Support\Format::rupiah($total) }}</td></tr></table>

    <div class="line"></div>
    <table>
        @foreach ($payments as $payment)
            <tr><td>{{ $payment['method'] }}</td><td class="r">{{ number_format($payment['amount'], 0, ',', '.') }}</td></tr>
            @if (! empty($payment['change']))
                <tr class="muted"><td>&nbsp;&nbsp;Diterima</td><td class="r">{{ number_format($payment['tendered'], 0, ',', '.') }}</td></tr>
                <tr class="b"><td>&nbsp;&nbsp;Kembalian</td><td class="r">{{ number_format($payment['change'], 0, ',', '.') }}</td></tr>
            @endif
            @if (! empty($payment['reference']))
                <tr class="muted"><td colspan="2">&nbsp;&nbsp;Ref: {{ $payment['reference'] }}</td></tr>
            @endif
        @endforeach
    </table>

    <div class="dbl"></div>
    <div class="c b big">LUNAS</div>
    <div class="line"></div>
    <div class="c">{{ $footer ?? 'Terima kasih.' }}</div>
    <div class="c muted">Simpan bukti ini sebagai tanda pembayaran yang sah.</div>
</div>

<div class="actions">
    <button type="button" onclick="window.print()">Cetak</button>
    <button type="button" class="sec" onclick="window.close()">Tutup</button>
</div>

@if ($auto)
    <script>
        // Dibuka dari layar kasir: langsung tampilkan jendela cetak.
        window.addEventListener('load', () => setTimeout(() => window.print(), 150));
    </script>
@endif
</body>
</html>
