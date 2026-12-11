# Galbim Downloader

Website alat file serba-ada: **olah PDF/dokumen** (ala iLovePDF) dan **download video/audio/gambar dari link** (ala SaveFrom), dalam satu tempat.

🌐 Live: **https://galbim.my.id**

Proyek kelompok mata kuliah Pemrograman Web 2 — Teknik Informatika.

| Nama | NIM |
|---|---|
| Sulthan Ghathfan Naufal Abbad | 231011401832 |
| Sultan Alif Syahbana | 231011400662 |
| Bima Pratama Setiawan | 231011400648 |

## Fitur

**Downloader dari link** — tempel link video/postingan, pilih format (MP4, MP3, JPG, PNG), lalu download. Hasilnya bisa diputar di PC, Android, dan iOS.

**Alat PDF & dokumen** (sebagian besar diproses langsung di browser):

- **Atur PDF:** gabung, pisah, atur halaman, putar, potong
- **Optimalkan:** kompres PDF, OCR
- **Konversi:** JPG ⇄ PDF, PDF ke Markdown, Word/Excel/PowerPoint/HTML ke PDF, PDF ke Word
- **Edit:** tambah teks, tanda tangan, watermark, nomor halaman
- **Keamanan:** samarkan (redact) dan bandingkan PDF
- **Gambar:** ubah format dan kompres gambar

**Akun pengguna** — daftar/masuk, login dengan Google, lupa password via email. Beberapa alat khusus untuk pengguna yang sudah masuk (tetap gratis).

## Teknologi

- **Backend:** Laravel 13 (PHP 8.3+), database SQLite
- **Frontend:** Blade, HTML, CSS, JavaScript
- **Downloader:** yt-dlp + ffmpeg, diproses oleh worker antrean (`php artisan sedot:worker`)
- **Email:** Resend · **Login sosial:** Google OAuth (Socialite)
- **Hosting:** Ubuntu Server + Nginx + PHP-FPM, dipublikasikan lewat Cloudflare Tunnel

## Menjalankan di komputer sendiri (Laragon / Windows)

1. Clone repo ke `C:\laragon\www\galbim`, lalu buka terminal di folder itu.
2. Install library dan siapkan pengaturan:
   ```sh
   composer install
   copy .env.example .env
   php artisan key:generate
   type nul > database\database.sqlite
   php artisan migrate
   ```
3. Taruh `yt-dlp.exe` dan `ffmpeg.exe` di folder `bin/` (tidak ikut di repo karena ukurannya besar).
4. Jalankan worker downloader di terminal terpisah:
   ```sh
   php artisan sedot:worker
   ```
5. Buka **http://galbim.test** (Laragon otomatis membuat alamat ini).

Isi `.env` untuk fitur opsional: `RESEND_API_KEY` (email lupa password), `GOOGLE_CLIENT_ID` & `GOOGLE_CLIENT_SECRET` (login Google), `ILOVEAPI_PUBLIC_KEY` (konversi dokumen Office).

> File `.env`, database, dan program di `bin/` sengaja tidak di-upload ke GitHub demi keamanan.
