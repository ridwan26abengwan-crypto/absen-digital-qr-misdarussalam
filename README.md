# MIS DARUSSALAM ABSENSI DIGITAL

Sistem Informasi Absensi Digital Peserta Didik Berbasis QR Code untuk **MIS Darussalam Wanasari (Madrasah Ibtidaiyah)** — dibangun menggunakan **Laravel 13**, **MySQL/MariaDB**, **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, **Lucide Icons**, **chillerlan/php-qrcode**, **html5-qrcode**, **DomPDF**, dan **PhpSpreadsheet**.

---

## Fitur Utama

1. **Autentikasi & Keamanan Berlapis**
   - Login berbasis Email atau Username dengan *rate limiting* (maks. 5 percobaan/menit).
   - Hashing password Bcrypt tanpa penyimpanan teks biasa.
   - Proteksi CSRF, XSS, SQL Injection (Eloquent ORM), dan HTTP Security Headers.
   - Opsional **Verifikasi OTP 6 Digit** khusus Administrator dan pengaturan kebijakan Lupa Kata Sandi.
   - **Audit Log** untuk seluruh aktivitas penting (login, CRUD siswa/guru/kelas, regenerasi QR, absensi manual, backup DB).

2. **Hak Akses Pengguna (RBAC)**
   - **Admin / Operator**: Akses penuh seluruh modul, manajemen akun, pengaturan madrasah, jadwal, keamanan, dan backup SQL.
   - **Kepala Madrasah**: Monitoring statistik madrasah, grafik kehadiran, data siswa & guru (read-only), rekapitulasi, serta cetak PDF/Excel.
   - **Guru / Wali Kelas**: Terisolasi hanya pada kelas binaan yang ditugaskan Admin; dapat memantau siswa kelasnya, scan QR, input absensi manual (bila diizinkan Admin), dan cetak rekap kelas.

3. **Manajemen Madrasah**
   - **Peserta Didik**: CRUD lengkap, foto profil, validasi anti-duplikat NIS & NISN, pencarian, filter kelas/status, pagination, **Import & Export Excel (`.xlsx`)**, serta penerbitan QR Code otomatis.
   - **Guru / Wali Kelas**: CRUD guru + akun login, reset password aman, aktif/nonaktifkan akun, izin absensi manual, penugasan wali kelas.
   - **Kelas / Rombel (Kelas 1–6)**: Pengelolaan rombel per tahun pelajaran, penempatan & pemindahan siswa, proteksi hapus jika sudah memiliki data terkait.

4. **Sistem QR Code & Kartu Identitas**
   - Token QR acak kriptografis (`MDS-...`) tanpa memuat data sensitif siswa.
   - Regenerasi QR otomatis menonaktifkan token QR lama.
   - Preview QR, Download PNG resolusi tinggi, serta cetak **Kartu Absensi Digital** (satuan, per kelas, semua siswa, ukuran proporsional dapat diatur, HTML Print & PDF).

5. **Scanner QR Code & Anti-Absensi Ganda**
   - Pemindaian kamera HP/laptop (mendukung pilih kamera depan/belakang) via `html5-qrcode` + input manual NIS/Token.
   - Validasi database transaksional + *unique constraint* `(student_id, attendance_date)` mencegah absensi ganda meski dipindai bersamaan.
   - Status notifikasi lengkap: `ABSENSI BERHASIL`, `SISWA SUDAH ABSEN`, `QR CODE TIDAK VALID`, `QR CODE TIDAK AKTIF`, `ABSENSI DI LUAR JADWAL`.

6. **Absensi Manual, Riwayat, Rekapitulasi & Laporan Resmi**
   - Input manual satuan & per kelas (Hadir, Terlambat, Sakit, Izin, Alpa).
   - Riwayat absensi dengan filter tanggal, bulan, tahun, kelas, status, dan metode.
   - Laporan: Harian, Mingguan, Bulanan, Semester, Per Kelas, Per Siswa, Keseluruhan Madrasah dengan perhitungan hari efektif & persentase kehadiran.
   - Cetak **PDF Kop Surat Resmi** (`YPI-DTQ / MIS DARUSSALAM WANASARI`) & **Export Excel**.

---

## Persyaratan Sistem

- PHP **8.3+** (teruji pada PHP 8.5.12) dengan ekstensi `pdo_mysql`, `gd`, `mbstring`, `openssl`, `zip`, `intl`, `xml`
- Composer **2.x**
- MySQL **8.0+** atau MariaDB **10.4+** (XAMPP)
- Node.js **20+** & NPM (untuk kompilasi asset Vite/Tailwind)

---

## Panduan Instalasi & Konfigurasi (XAMPP / Localhost)

1. **Masuk ke direktori proyek:**
   ```bash
   cd c:\xampp\htdocs\absensi-digital
   ```

2. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi file `.env`:**
   Salin `.env.example` menjadi `.env` (jika belum ada) lalu sesuaikan konfigurasi database:
   ```env
   APP_NAME="MIS Darussalam Absensi Digital"
   APP_URL=http://localhost/absensi-digital/public
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=mis_darussalam_absensi
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Buat database MySQL:**
   ```sql
   CREATE DATABASE mis_darussalam_absensi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Generate key, jalankan migrasi, seeder, dan storage link:**
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   ```

6. **Menjalankan Aplikasi:**
   - **Melalui Artisan Server (direkomendasikan saat development):**
     ```bash
     php artisan serve
     ```
     Buka di browser: `http://127.0.0.1:8000`
   - **Melalui XAMPP Apache (Laptop & Jaringan Wi-Fi / HP):**
     Pastikan **Apache** & **MySQL** aktif di XAMPP Control Panel, lalu buka:
     - Dari laptop ini: `http://localhost/absensi-digital/public` (atau `http://localhost/absensi-digital`)
     - Dari HP / laptop lain di jaringan Wi-Fi yang sama (ganti sesuai IPv4 Wi-Fi aktif, misal `192.168.70.104`):
       `http://192.168.70.104/absensi-digital/public`
     - Untuk cek IPv4 Wi-Fi saat pindah jaringan, jalankan `ipconfig` di CMD/PowerShell dan lihat bagian **Wireless LAN adapter Wi-Fi → IPv4 Address**.
     - Pastikan **Windows Defender Firewall** mengizinkan `httpd.exe` (Apache) pada jaringan Private/Public agar perangkat lain bisa terhubung.

---

## Akun Awal (Hasil Seeder)

Segera ubah kata sandi melalui menu **Pengaturan > Manajemen Akun** setelah login pertama kali (atau atur env `SEED_ADMIN_PASSWORD`, `SEED_KEPALA_PASSWORD`, `SEED_GURU_PASSWORD` sebelum seeding):

| Peran | Email / Username | Password Default |
|---|---|---|
| **Admin / Operator** | `misdarussalam26@gmail.com` / `MIS DARUSSALAM` | `Darussalam26` |
| **Kepala Madrasah** | `kepala@misdarussalam.sch.id` / `kepalamadrasah` | `KepalaMI@2026` |
| **Guru / Wali Kelas I** | `alisya@misdarussalam.sch.id` / `guru1` | `GuruMI@2026` |

---

## Pengujian Otomatis

Jalankan seluruh pengujian fitur & keamanan:
```bash
php artisan test
```

---

## Panduan Deployment Hosting (Shared Hosting / VPS)

1. Upload seluruh file proyek (kecuali `node_modules/` jika asset `public/build/` sudah dikompilasi dengan `npm run build`).
2. Arahkan *Document Root* domain/subdomain ke folder `public/`. (Pada shared hosting cPanel, gunakan symlink atau pindahkan isi `public/` ke `public_html/` dengan menyesuaikan path `require` di `index.php`).
3. Set `.env` produksi:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://absensi.misdarussalam.sch.id
   SESSION_SECURE_COOKIE=true
   ```
4. Buat database MySQL di panel hosting, isi kredensial `DB_*` di `.env`, lalu jalankan:
   ```bash
   php artisan migrate --force --seed
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Pastikan domain menggunakan **HTTPS (SSL)** agar fitur kamera HP pada halaman **Scan QR Code** dapat diizinkan oleh browser modern.
