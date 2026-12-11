# E-Learning

Kelas kuliah daring: materi per pertemuan, tugas dengan batas waktu dan penilaian, kuis pilihan ganda berwaktu yang dinilai otomatis, forum diskusi, dan rekap nilai.

> Proyek portofolio. Kampus **Universitas Cendekia Nusantara** beserta seluruh nama orang, NIM, nominal, dan dokumen di dalamnya **fiktif**. Fitur dimodelkan dari layanan umum perguruan tinggi di Indonesia, tanpa memakai nama, logo, atau identitas kampus nyata.

![10-kelas](docs/screenshots/10-kelas.png)
![11-materi](docs/screenshots/11-materi.png)

## Fitur

| Modul | Isi |
| --- | --- |
| **Kelas** | Gabung dengan kode kelas, atau ditambahkan dosen/pengelola lewat NIM |
| **Materi** | Teks, tautan, atau berkas per pertemuan |
| **Tugas** | Batas waktu, pengumpulan terlambat opsional dan ditandai, nilai + umpan balik, tidak bisa diubah setelah dinilai |
| **Kuis** | Soal diacak, timer, jawaban tersimpan otomatis, selesai otomatis saat waktu habis, nilai langsung |
| **Forum** | Diskusi per kelas antara dosen dan mahasiswa |
| **Rekap nilai** | Tugas + kuis per mahasiswa, ekspor Excel |
| **Inti bersama** | Login + 2FA, peran & izin yang bisa diubah dari layar, audit log, profil kampus, website publik + pengumuman + sitemap, pencarian cepat Ctrl K, ekspor Excel/PDF |

## Teknologi

PHP 8.3 · Laravel 13 · Livewire 4 · Fortify · spatie/laravel-permission 7 · dompdf · OpenSpout · Tailwind CSS 4 (Vite) · PostgreSQL 16.

**32 test (162 assertion)** lulus di SQLite **dan** PostgreSQL.

## Instalasi (Windows PowerShell)

```powershell
.\install.ps1
```

Pemasang akan: membuat proyek Laravel 13, memasang paket, menyalin kode, **menanyakan kata sandi PostgreSQL lalu membuat database `kampus_elearning` sendiri**, membangun aset, mengisi data contoh, dan menjalankan test.

Nyalakan dengan `php artisan serve --port=8003` (atau `2-NYALAKAN-SEMUA.bat` untuk semua aplikasi), lalu buka **http://localhost:8003**. macOS/Linux: `bash install.sh`.

### Akun contoh (kata sandi semua: `password`)

| Email | Peran |
| --- | --- |
| `mahasiswa@kampus.test` | Mahasiswa |
| `dosen@kampus.test` | Dosen |
| `admin.elearning@kampus.test` | Pengelola |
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
