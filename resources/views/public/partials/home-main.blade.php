<section id="alur" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-20">
    <h2 class="font-display text-3xl font-semibold tracking-tight text-[#1c2554] sm:text-4xl">Alur tugas akhir</h2>
    <ol class="mt-10 grid gap-8 md:grid-cols-5">
        @foreach ([
            ['Ajukan judul', 'Tulis judul, bidang kajian, dan latar belakang singkat. Lampirkan draf bila ada.'],
            ['Pembimbing ditetapkan', 'Kaprodi menyetujui judul dan memilih pembimbing sesuai keahlian dan kuota.'],
            ['Bimbingan', 'Setiap pertemuan dicatat di kartu bimbingan dan diparaf dosen secara daring.'],
            ['Seminar proposal', 'Daftar dengan naskah Bab I–III. Kaprodi menjadwalkan dan menetapkan penguji.'],
            ['Sidang akhir', 'Penguji memberi nilai di sistem; berita acara dan nilai akhir terbit otomatis.'],
        ] as $i => [$title, $body])
            <li class="border-t-4 border-[#3730a3] pt-4">
                <span class="font-display text-3xl font-semibold text-[#3730a3]">{{ $i + 1 }}</span>
                <h3 class="mt-2 font-display text-lg font-semibold text-[#1c2554]">{{ $title }}</h3>
                <p class="mt-2 leading-relaxed text-[#4b5563]">{{ $body }}</p>
            </li>
        @endforeach
    </ol>
</section>
