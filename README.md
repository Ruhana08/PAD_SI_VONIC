# Vonic — Sistem E-Voting Piknik DTEDI SV UGM

**Vonic** adalah aplikasi web e-voting untuk memfasilitasi pemilihan kegiatan wisata bersama (pembagian kelompok peserta, destinasi paket wisata, desain kaos, dan ukuran kaos) bagi sivitas akademika **Departemen Teknik Elektro dan Informatika (DTEDI) Sekolah Vokasi UGM**.

---

## Fitur Utama

### Portal Sivitas / Pemilih
- **Login Google SSO UGM:** Autentikasi khusus akun `@mail.ugm.ac.id` yang terdaftar pada daftar Akun Pengguna.
- **Beranda (`/home`):** Menampilkan polling aktif dengan hitung mundur waktu (*countdown*), status partisipasi, FAQ panduan voting, serta riwayat hasil polling yang dibuka untuk publik.
- **Alur Voting 4 Tahap (`/voting`):**
  1. Pemilihan pengaturan kelompok peserta.
  2. Pemilihan paket destinasi wisata lengkap dengan galeri foto serta filter daerah, kategori, jarak, dan durasi.
  3. Pemilihan desain kaos, panduan *size chart*, dan jumlah per ukuran kaos.
  4. Peninjauan ulang pilihan sebelum konfirmasi pengiriman suara.
- **Riwayat & Profil (`/riwayat`, `/profile`):** Melihat daftar hasil polling yang dipublikasikan serta riwayat pilihan pribadi.
- **Notifikasi (`/notifikasi`):** Pemberitahuan saat polling baru dibuka, konfirmasi suara tersimpan, dan pengumuman hasil resmi.

### Panel Admin & Master Admin
- **Dashboard (`/admin/dashboard`):** Ringkasan tingkat partisipasi, suara masuk, pemilih yang belum memilih, hasil sementara tiap kategori, dan aktivitas terbaru.
- **Pembuatan & Penjadwalan Polling (`/admin/polling/create`):** Dukungan status `Draft`, `Terjadwal`, `Aktif`, dan `Selesai`, termasuk upload galeri foto wisata/kaos dan konfigurasi *size chart*.
- **Monitoring Polling Aktif (`/admin/polling/aktif`):** Rekapitulasi suara Dosen vs Tendik, tabel aktivitas pemilih, pengumuman pemenang resmi, serta export data ukuran kaos ke CSV (`/admin/polling/aktif/export-kaos`).
- **Arsip & Kontrol Akses (`/admin/polling/arsip`):** Pengelolaan status polling dan pengaturan akses `Publik` / `Private` agar hasil polling tampil atau disembunyikan di beranda user.
- **Manajemen Akun & Log Aktivitas (`/admin/akun`, `/admin/kelola-admin`):** CRUD akun pemilih beserta import CSV, serta pengelolaan akun Admin dan log aktivitas (khusus `master_admin`).

---

## Teknologi yang Digunakan

- **Backend:** PHP `>= 8.4.1`, Laravel `13`, Laravel Sanctum `^4.0`, Laravel Socialite `^5.33`, Maatwebsite Excel `3.1.70`
- **Frontend:** Blade Templates, Tailwind CSS `^4.0`, Vite `^8.4`, Alpine.js, Hotwired Turbo, Flatpickr
- **Database:** MySQL / MariaDB (mendukung juga SQLite untuk pengujian lokal)

---

## Instalasi & Menjalankan Secara Lokal

### 1. Prasyarat
- PHP `>= 8.4.1` (beserta ekstensi standar Laravel seperti `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`/`zip`)
- Composer & Node.js + npm
- MySQL / MariaDB (misalnya via Laragon)

### 2. Clone & Install Dependensi
```bash
git clone https://github.com/Ruhana08/PAD_SI_VONIC.git
cd PAD_SI_VONIC

composer install
npm install
npm run build
```

### 3. Konfigurasi Environment (`.env`)
Salin `.env.example` menjadi `.env`, lalu generate application key dan symlink storage:
```bash
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

Sesuaikan variabel penting di `.env`:
- **Aplikasi & Timezone:**
  - `APP_URL` (contoh: `http://127.0.0.1:8000` atau domain produksi)
  - `APP_TIMEZONE=Asia/Jakarta`
- **Database MySQL:**
  - `DB_CONNECTION=mysql`
  - `DB_HOST=127.0.0.1`
  - `DB_PORT=3306`
  - `DB_DATABASE=...`
  - `DB_USERNAME=...`
  - `DB_PASSWORD=...`
- **Google OAuth (Login Sivitas):**
  - `GOOGLE_CLIENT_ID=...`
  - `GOOGLE_CLIENT_SECRET=...`
  - `GOOGLE_REDIRECT_URI=${APP_URL}/auth/google/callback`
  *(Pastikan URL callback tersebut juga didaftarkan pada Authorized Redirect URIs di Google Cloud Console.)*
- **SMTP Mail (Reset Kata Sandi Admin):**
  - `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- **Seeder Master Admin:**
  - `MASTER_ADMIN_NAME="Master Admin Vonic"`
  - `MASTER_ADMIN_EMAIL=...` *(wajib domain `@mail.ugm.ac.id`)*
  - `MASTER_ADMIN_PASSWORD=...`

### 4. Setup Database
- **Opsi A — Database baru (Migration & Seeder):**
  ```bash
  php artisan migrate --seed
  ```
  `DatabaseSeeder` menjalankan `MasterAdminSeeder` untuk menyiapkan akun `master_admin` berdasarkan variabel `MASTER_ADMIN_*` di `.env`.
- **Opsi B — Memindahkan data dari dump `.sql`:**
  Import file `.sql` ke database MySQL tujuan terlebih dahulu. Jika memakai data beserta gambar upload, salin isi folder `storage/app/public/` ke server tujuan dan pastikan `php artisan storage:link` sudah dijalankan.

### 5. Jalankan Aplikasi
```bash
php artisan serve
```
Untuk pengembangan frontend dengan *hot-reload*:
```bash
npm run dev
```

- **Halaman User / Login Sivitas:** `/` atau `/user-login`
- **Halaman Login Admin:** `/admin/login`

---

## Penjadwalan Tugas (Scheduler)

Aplikasi memiliki command `notif:polling-reminder` yang dijadwalkan setiap hari pukul `07:00` di `routes/console.php` untuk mengirim pengingat H-1 sebelum polling berakhir dan menutup polling yang melewati batas tanggal selesai.

Untuk mengaktifkannya di server produksi, jalankan cron berikut setiap menit:
```bash
* * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Catatan Keamanan

- Jangan pernah melakukan commit file `.env`, file `.env.*` cadangan (selain `.env.example`), dump database (`*.sql`, `*.sqlite`, `*.db`), maupun file kunci/sertifikat (`*.key`, `*.pem`) ke repository Git.
- Selalu jalankan `php artisan key:generate` dengan key baru pada setiap environment/server deploy.
