# Sistem Bimbingan Tugas Akhir

Bimbingan skripsi dari pengajuan judul sampai sidang: kaprodi menetapkan pembimbing sesuai kuota, kartu bimbingan diparaf daring, seminar dan sidang terjadwal tanpa bentrok, nilai dan berita acara terbit otomatis.

> Proyek portofolio. Kampus **Universitas Cendekia Nusantara** beserta seluruh nama orang, NIM, nominal, dan dokumen di dalamnya **fiktif**. Fitur dimodelkan dari layanan umum perguruan tinggi di Indonesia, tanpa memakai nama, logo, atau identitas kampus nyata.

![00-home](docs/screenshots/00-home.png)
![10-ta](docs/screenshots/10-ta.png)

## Fitur

| Modul | Isi |
| --- | --- |
| **Pengajuan judul** | Judul, bidang, latar belakang, draf proposal; kaprodi menyetujui, minta perbaikan, atau menolak |
| **Pembimbing** | Satu atau dua pembimbing, kuota per dosen, cek kemiripan judul di bidang yang sama |
| **Kartu bimbingan** | Mahasiswa mencatat pertemuan, dosen memaraf atau menolak dengan arahan; kartu bimbingan PDF |
| **Seminar & sidang** | Syarat jumlah bimbingan (4 dan 8, dari setiap pembimbing), penjadwalan dengan cek bentrok ruang dan penguji |
| **Penilaian** | Penguji mengisi nilai setelah ujian dimulai; rata-rata, huruf mutu, berita acara PDF bernomor |
| **Rekap** | Status semua tugas akhir, beban bimbingan dosen, mahasiswa yang lama tidak bimbingan, ekspor Excel |
| **Website** | Jadwal seminar & sidang publik per program studi |
| **Inti bersama** | Login + 2FA, peran & izin yang bisa diubah dari layar, audit log, profil kampus, website publik + pengumuman + sitemap, pencarian cepat Ctrl K, ekspor Excel/PDF |

## Teknologi

PHP 8.3 · Laravel 13 · Livewire 4 · Fortify · spatie/laravel-permission 7 · dompdf · OpenSpout · Tailwind CSS 4 (Vite) · PostgreSQL 16.

**34 test (263 assertion)** lulus di SQLite **dan** PostgreSQL.

## Instalasi (Windows PowerShell)

```powershell
.\install.ps1
```

Pemasang akan: membuat proyek Laravel 13, memasang paket, menyalin kode, **menanyakan kata sandi PostgreSQL lalu membuat database `kampus_bimbingan` sendiri**, membangun aset, mengisi data contoh, dan menjalankan test.

Nyalakan dengan `php artisan serve --port=8004` (atau `2-NYALAKAN-SEMUA.bat` untuk semua aplikasi), lalu buka **http://localhost:8004**. macOS/Linux: `bash install.sh`.

### Akun contoh (kata sandi semua: `password`)

| Email | Peran |
| --- | --- |
| `mahasiswa@kampus.test` | Mahasiswa |
| `dosen@kampus.test` | Dosen |
| `kaprodi.si@kampus.test` | Kaprodi |
| `admin.ta@kampus.test` | Pengelola |
| `admin@kampus.test` | Admin |

## Sebelum dipakai sungguhan

1. Ubah `KAMPUS_DEMO=false` di `.env`, lalu `php artisan migrate:fresh --force` (tanpa data contoh) dan `php artisan kampus:admin` untuk membuat admin pertama.
2. Ganti semua kata sandi contoh; jangan memasukkan data asli ke server demo.
3. Isi profil kampus dan rekening di menu **Profil Kampus**.
4. Untuk QRIS sungguhan isi `PAYMENT_GATEWAY_MODE` dan `MIDTRANS_SERVER_KEY`.
5. Jangan pernah meng-commit berkas `.env`.

## Test

```powershell
php vendor/bin/phpunit
```

Dikembangkan oleh **Daman Sembiring**.
