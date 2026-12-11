<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.style')
</head>
<body>
<div class="kop">
    <div class="name">{{ $campus }}</div>
    <div class="bold">{{ $report['title'] }}</div>
    <div class="small muted">{{ $period ? $period.' · ' : '' }}Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ $printedBy }}</div>
</div>

@if (! empty($report['summary']))
    <p>
        @foreach ($report['summary'] as $label => $value)
            <span class="bold">{{ $label }}:</span> {{ $value }} &nbsp;&nbsp;
        @endforeach
    </p>
@endif

<table class="lines">
    <tr>
        @foreach ($report['columns'] as $column)
            <th>{{ $column }}</th>
        @endforeach
    </tr>
    @forelse ($report['rows'] as $row)
        <tr>
            @foreach ($row as $cell)
                <td class="{{ is_int($cell) ? 'right' : '' }}">{{ is_int($cell) ? number_format($cell, 0, ',', '.') : $cell }}</td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($report['columns']) }}" class="center muted">Tidak ada data.</td></tr>
    @endforelse
</table>
</body>
</html>
