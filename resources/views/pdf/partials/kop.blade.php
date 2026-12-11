@php $logo = public_path('images/logo.png'); @endphp
<table class="kop">
    <tr>
        @if (is_file($logo))
            <td style="width: 14mm; vertical-align: middle;">
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents($logo)) }}" style="width: 12mm; height: 12mm;" alt="">
            </td>
        @endif
        <td style="vertical-align: middle;">
            <div class="name">{{ $campus['name'] }}</div>
            @if (filled($campus['address']))
                <div class="small">{{ $campus['address'] }}</div>
            @endif
            @php
                $contact = array_filter([
                    filled($campus['phone']) ? 'Telp. '.$campus['phone'] : null,
                    $campus['email'] ?: null,
                    $campus['license'] ?: null,
                ]);
            @endphp
            @if ($contact)
                <div class="small muted">{{ implode(' · ', $contact) }}</div>
            @endif
        </td>
    </tr>
</table>
{{-- Kaki halaman: diulang di setiap halaman oleh dompdf karena position: fixed. --}}
<div class="doc-footer">
    Dicetak {{ now()->format('d/m/Y H:i') }}@auth oleh {{ auth()->user()->name }}@endauth · {{ config('app.name') }} — dikembangkan oleh {{ config('kampus.developer.name') }}
</div>
