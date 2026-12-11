@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">@include('pdf.partials.style')<style>body { font-size: 10pt; line-height: 1.45; } p { margin: 0 0 3mm; text-align: justify; }</style></head>
<body>
@include('pdf.partials.kop')
<h1 class="center" style="text-decoration: underline;">BERITA ACARA {{ strtoupper($e->kind->label()) }}</h1>
<p class="center small">Nomor: {{ $e->minutes_number }}</p>

<p>Pada hari {{ $e->scheduled_at->translatedFormat('l') }}, tanggal {{ Format::longDate($e->scheduled_at) }}, pukul {{ $e->scheduled_at->format('H.i') }} WIB, bertempat di {{ $e->room }}, telah dilaksanakan {{ strtolower($e->kind->label()) }} tugas akhir mahasiswa:</p>

<table class="grid" style="margin: 0 0 3mm 8mm; width: auto;">
    <tr><td style="width: 36mm;">Nama</td><td>: <span class="bold">{{ $t->student->name }}</span></td></tr>
    <tr><td>NIM</td><td>: {{ $t->student->identity_number }}</td></tr>
    <tr><td>Program studi</td><td>: {{ $t->studyProgram->full_name }}</td></tr>
    <tr><td>Judul</td><td>: {{ $t->title }}</td></tr>
</table>

<p>dengan tim penguji dan nilai sebagai berikut:</p>
<table class="lines">
    <thead><tr><th style="width: 8mm;">No</th><th>Nama</th><th style="width: 34mm;">Jabatan</th><th style="width: 20mm;" class="right">Nilai</th></tr></thead>
    <tbody>
        @foreach ($e->examiners as $i => $x)
            <tr><td class="center">{{ $i + 1 }}</td><td>{{ $x->lecturer->name }}</td><td>{{ $x->roleLabel() }}</td><td class="right">{{ Format::decimal($x->score) }}</td></tr>
        @endforeach
        <tr><td colspan="3" class="right bold">Rata-rata</td><td class="right bold">{{ Format::decimal($e->score) }}</td></tr>
    </tbody>
</table>

<p style="margin-top: 4mm;">Berdasarkan hasil penilaian tersebut, mahasiswa dinyatakan <span class="bold">{{ strtoupper($e->result->label()) }}</span>@if ($e->kind === \App\Enums\ExamKind::Defense && $e->result->passed()) dengan nilai huruf <span class="bold">{{ \App\Models\Thesis::letterFor($e->score) }}</span>@endif.</p>
@if ($e->result_note)<p>Catatan: {{ $e->result_note }}</p>@endif
@if ($e->examiners->whereNotNull('notes')->isNotEmpty())
    <p class="bold" style="margin-top: 3mm;">Catatan revisi penguji</p>
    <ul style="margin: 0; padding-left: 5mm;">
        @foreach ($e->examiners->whereNotNull('notes') as $x)<li>{{ $x->lecturer->name }}: {{ $x->notes }}</li>@endforeach
    </ul>
@endif

<div class="sign">
    Ditetapkan {{ Format::longDate($e->finalized_at) }}<br>
    Ketua penguji
    <div style="height: 18mm;"></div>
    <span class="bold">{{ $e->examiners->firstWhere('role', 'ketua')?->lecturer->name }}</span>
</div>
</body>
</html>
