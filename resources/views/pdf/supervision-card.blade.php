@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">@include('pdf.partials.style')</head>
<body>
@include('pdf.partials.kop')
<h1 class="center">KARTU BIMBINGAN TUGAS AKHIR</h1>
<p class="center small muted">{{ $t->studyProgram->full_name }} · {{ $t->studyProgram->faculty->name }}</p>

<table class="grid" style="margin: 4mm 0;">
    <tr><td style="width: 38mm;">Nama</td><td>: <span class="bold">{{ $t->student->name }}</span></td></tr>
    <tr><td>NIM</td><td>: {{ $t->student->identity_number }}</td></tr>
    <tr><td>Judul</td><td>: {{ $t->title }}</td></tr>
    @foreach ($t->supervisors as $sup)
        <tr><td>{{ $sup->pivot->position == 1 ? 'Pembimbing utama' : 'Pembimbing pendamping' }}</td><td>: {{ $sup->name }}</td></tr>
    @endforeach
    <tr><td>Judul disetujui</td><td>: {{ Format::longDate($t->approved_at) }}</td></tr>
</table>

<table class="lines">
    <thead><tr><th style="width: 7mm;">No</th><th style="width: 24mm;">Tanggal</th><th>Topik dan arahan</th><th style="width: 38mm;">Dosen</th><th style="width: 24mm;">Diparaf</th></tr></thead>
    <tbody>
        @forelse ($logs as $i => $log)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $log->met_on->format('d/m/Y') }}<br><span class="small muted">{{ $log->mode }}</span></td>
                <td><span class="bold">{{ $log->topic }}</span>@if ($log->lecturer_notes)<br><span class="small">Arahan: {{ $log->lecturer_notes }}</span>@endif</td>
                <td>{{ $log->lecturer->name }}</td>
                <td class="small">{{ $log->reviewed_at?->format('d/m/Y H:i') }}<br>secara elektronik</td>
            </tr>
        @empty
            <tr><td colspan="5" class="center muted">Belum ada bimbingan yang disetujui.</td></tr>
        @endforelse
    </tbody>
</table>
<p class="small muted" style="margin-top: 3mm;">Jumlah bimbingan disetujui: {{ $logs->count() }}. Syarat seminar proposal {{ config('kampus.min_logs_seminar') }} kali, sidang akhir {{ config('kampus.min_logs_defense') }} kali. Paraf dosen dilakukan di sistem; kartu ini sah tanpa tanda tangan basah.</p>
</body>
</html>
