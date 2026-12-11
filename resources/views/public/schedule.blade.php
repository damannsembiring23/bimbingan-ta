<x-layouts.public title="Jadwal seminar & sidang" description="Jadwal seminar proposal dan sidang akhir tugas akhir yang terbuka untuk dihadiri mahasiswa.">
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto max-w-6xl px-5 py-14">
            <h1 class="font-display text-4xl font-semibold tracking-tight sm:text-5xl">Jadwal seminar &amp; sidang</h1>
            <p class="mt-3 max-w-2xl text-lg text-[#cfd4f2]">Seminar proposal terbuka untuk dihadiri mahasiswa lain. Datang 10 menit sebelum mulai dan isi daftar hadir di ruang ujian.</p>
            <form method="get" class="mt-8 flex flex-wrap items-center gap-3">
                <label for="prodi" class="sr-only">Program studi</label>
                <select id="prodi" name="prodi" onchange="this.form.submit()" class="rounded-full border-0 bg-white px-5 py-2.5 text-[#1f2a37] focus:ring-4 focus:ring-[#f2b63d]">
                    <option value="">Semua program studi</option>
                    @foreach ($programs as $p)<option value="{{ $p->id }}" @selected($prodi === $p->id)>{{ $p->full_name }}</option>@endforeach
                </select>
                <noscript><button class="rounded-full bg-[#f2b63d] px-5 py-2.5 font-semibold text-[#1c2554]">Tampilkan</button></noscript>
            </form>
        </div>
    </section>
    <div class="mx-auto max-w-6xl px-5 py-12">
        @forelse ($exams as $date => $items)
            <section class="mb-10">
                <h2 class="font-display text-2xl font-semibold text-[#1c2554]">{{ \Carbon\Carbon::parse($date)->translatedFormat('l, j F Y') }}</h2>
                <ul class="mt-4 divide-y divide-[#d9dcf2] border-y border-[#d9dcf2]">
                    @foreach ($items as $e)
                        <li class="grid gap-2 py-4 sm:grid-cols-[7rem_10rem_1fr] sm:gap-6">
                            <span class="font-display text-xl font-semibold tabular-nums text-[#3730a3]">{{ $e->scheduled_at->format('H.i') }}</span>
                            <span class="text-[#4b5563]">{{ $e->room }}<br><span class="text-sm">{{ $e->kind->label() }}</span></span>
                            <span>
                                <span class="font-semibold text-[#1c2554]">{{ $e->thesis->student->name }}</span> <span class="text-sm text-[#6b7280]">· {{ $e->thesis->studyProgram->name }}</span>
                                <span class="mt-1 block text-[#4b5563]">{{ $e->thesis->title }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="text-lg text-[#4b5563]">Belum ada seminar atau sidang terjadwal{{ $prodi ? ' untuk program studi ini' : '' }}.</p>
        @endforelse
        <p class="mt-6 text-sm text-[#6b7280]">{{ $finishedCount }} mahasiswa telah lulus sidang tugas akhir tahun {{ now()->year }}.</p>
    </div>
</x-layouts.public>
