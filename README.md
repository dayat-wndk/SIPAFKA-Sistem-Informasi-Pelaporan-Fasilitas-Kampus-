# SIPAFKA — Sistem Informasi Pelaporan Fasilitas Kampus

Aplikasi web pelaporan dan penanganan kerusakan fasilitas kampus di lingkungan **FMIPA Universitas Halu Oleo**. Sistem ini menghubungkan **Pelapor** (mahasiswa/dosen/staf), **Admin FMIPA**, dan **Teknisi** dalam satu alur pelaporan yang terstruktur mulai dari pengajuan laporan hingga perbaikan selesai.

---

## Anggota Kelompok & Pembagian Modul

| No | Nama Anggota | Peran / Modul |
|---|---|---|
| 1 | **Hatman Firdayat** | Autentikasi, Layout Bersama, & Modul Pelapor (Dashboard, Buat Laporan, Riwayat, Detail) |
| 2 | **Szhella (Zelda)** | Penyempurnaan Form Pelaporan, Unggah Foto, Pencarian, & Pagination Pelapor |
| 3 | **Mirawati** | Modul Admin Verifikasi Laporan, Penolakan, & Penugasan Teknisi |
| 4 | **Nur Rusydah Wahid** | Modul Admin Master Data (Kelola Pengguna & Kelola Fasilitas FMIPA) |
| 5 | **Muh. Iman Samudra** | Modul Teknisi (Daftar Tugas, Mulai Perbaikan, & Pembaruan Progres) |

---

## Fitur Utama

### 1. Autentikasi & Pendaftaran (`/login`, `/register`)
- Pendaftaran akun **Pelapor** baru secara mandiri melalui halaman `/register`.
- Login terpusat untuk tiga peran (`pelapor`, `admin`, `teknisi`) dengan pengalihan dashboard otomatis.
- Pemeriksaan status akun aktif/nonaktif oleh middleware.

### 2. Ruang Pelapor (`/pelapor/*`)
- Dashboard ringkasan status laporan milik sendiri.
- Formulir pelaporan kerusakan fasilitas beserta unggah foto bukti kerusakan.
- Halaman konfirmasi nomor laporan (`SIP-XXX`).
- Riwayat laporan dengan pencarian, pagination, dan timeline progres perbaikan lengkap.

### 3. Ruang Admin FMIPA (`/admin/*`)
- Dashboard statistik dan distribusi status seluruh laporan masuk.
- Verifikasi laporan (`Disetujui` / `Ditolak` beserta alasan penolakan) dan penugasan teknisi.
- Kelola data pengguna (tambah, ubah, filter peran/status, dan aktifkan/nonaktifkan akun).
- Kelola data fasilitas FMIPA (tambah, ubah, filter gedung, jumlah laporan terkait, dan hapus aman).

### 4. Ruang Teknisi (`/teknisi/*`)
- Dashboard ringkasan tugas yang ditugaskan kepada teknisi yang sedang login.
- Daftar tugas perbaikan, mulai pengerjaan (`Diproses`), serta pembaruan catatan dan status penyelesaian (`Selesai`).

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3+, Laravel 13
- **Frontend:** Blade Templates, CSS & JavaScript statis (`public/css/`, `public/js/`)
- **Database:** SQLite (default lokal) atau MySQL
- **Testing:** PHPUnit 12

---

## Cara Instalasi & Menjalankan di Lokal

1. **Clone repositori dan masuk ke folder proyek:**
   ```bash
   git clone https://github.com/dayat-wndk/SIPAFKA-Sistem-Informasi-Pelaporan-Fasilitas-Kampus-.git
   cd SIPAFKA-Sistem-Informasi-Pelaporan-Fasilitas-Kampus-
   ```

2. **Pasang dependensi PHP:**
   ```bash
   composer install
   ```

3. **Salin konfigurasi environment dan buat app key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Secara default menggunakan SQLite. Jika ingin memakai MySQL Laragon, sesuaikan konfigurasi `DB_*` di file `.env`.)*

4. **Jalankan migrasi, seeder data awal, dan tautkan storage:**
   ```bash
   php artisan migrate --seed
   php artisan db:seed --class=Modul1DemoSeeder
   php artisan storage:link
   ```

5. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses `http://localhost:8000`.

---

## Akun Demo Bawaan (`UserSeeder`)

Semua akun demo menggunakan kata sandi: `password123`

| Peran | Email |
|---|---|
| **Admin FMIPA** | `admin.fmipa@uho.ac.id` |
| **Pelapor** | `nadia@uho.ac.id` |
| **Pelapor** | `rizal@uho.ac.id` |
| **Teknisi** | `andi@uho.ac.id` |
| **Teknisi** | `siti@uho.ac.id` |

---

## Pengujian Otomatis

Untuk menjalankan pengujian fitur aplikasi:
```bash
php artisan test
```
