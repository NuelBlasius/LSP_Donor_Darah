# 🎓 DonorDarah

DonorDarah merupakan Sistem Informasi Pendaftaran Donor Darah berbasis web yang dibangun menggunakan **Laravel 13**. Sistem ini membantu masyarakat melihat jadwal donor, mendaftar secara online, mengunggah bukti pembayaran simulasi, serta memantau status pendaftaran. Admin dapat mengelola jadwal dan pengumuman serta memverifikasi akun, pendaftaran, dan pembayaran pendonor.

---

## 📌 Fitur Utama

### 🩸 Pendonor

- Registrasi akun dan login
- Mengelola profil pendonor
- Mengunggah KTP untuk verifikasi akun
- Melihat jadwal, lokasi, kuota, biaya, dan batas pendaftaran donor
- Mendaftar pada jadwal donor yang tersedia
- Melihat status dan riwayat pendaftaran
- Memilih metode pembayaran simulasi Virtual Account atau QRIS
- Mengunggah bukti pembayaran dan melihat status verifikasinya
- Melihat notifikasi dan pengumuman
- Mengakses informasi persiapan, proses, dan perawatan setelah donor melalui Bantuan Donor

### 👨‍💼 Administrator

- Login Admin dan Dashboard Admin
- Mengelola jadwal donor
- Mengelola pengumuman
- Memverifikasi akun dan dokumen KTP pendonor
- Menyetujui atau menolak pendaftaran donor
- Memeriksa dan memverifikasi bukti pembayaran
- Memberikan alasan penolakan akun, pendaftaran, atau pembayaran
- Melihat data pendonor dan pendaftar

---

# 🛠 Teknologi

- Laravel 13
- PHP 8.3 atau lebih baru
- MySQL
- Bootstrap 5
- Blade Template
- Vite, Node.js, dan npm

---

# 📂 Struktur Fitur

```text
Halaman Publik
│
├── Beranda
└── Layanan dan Jadwal Donor

Autentikasi
│
├── Registrasi
├── Login
├── Pemulihan Kata Sandi
└── Logout

Pendonor
│
├── Dashboard
├── Profil dan Verifikasi Akun
├── Pendaftaran Donor
├── Pembayaran
├── Riwayat Pendaftaran dan Notifikasi
└── Bantuan Donor

Administrator
│
├── Dashboard
├── Verifikasi Akun dan Dokumen KTP
├── Manajemen Jadwal dan Pendaftar
├── Verifikasi Pendaftaran dan Pembayaran
└── Manajemen Pengumuman
```

---

# 🗄 Database

Beberapa tabel utama:

- `users` - akun, profil, peran, status verifikasi, dan dokumen identitas
- `donor_schedules` - jadwal, lokasi, kuota, biaya, dan batas pendaftaran
- `donor_registrations` - data pendaftaran, status, dan informasi pembayaran
- `announcements` - pengumuman yang dikelola admin
- `donor_notifications` - notifikasi untuk pendonor

---

# 📄 Alur Pendaftaran

1. Pendonor mendaftar akun dan mengunggah KTP.
2. Admin memverifikasi akun pendonor.
3. Pendonor yang akunnya disetujui memilih jadwal donor yang masih dibuka.
4. Pendonor mengisi dan mengirim formulir pendaftaran.
5. Admin memeriksa pendaftaran dan menyetujui atau menolaknya dengan alasan.
6. Setelah pendaftaran disetujui, pendonor memilih metode pembayaran simulasi.
7. Pendonor mengunggah bukti pembayaran untuk diperiksa admin.
8. Admin memverifikasi pembayaran dan pendonor dapat melihat status akhirnya.

---

# 📷 Tampilan Sistem

Halaman Publik

- Beranda DonorDarah
- Informasi layanan dan jadwal donor
- Detail lokasi, kuota, biaya, serta batas pendaftaran

Pendonor

- Dashboard
- Profil dan verifikasi akun
- Formulir pendaftaran donor
- Pembayaran dan riwayat pendaftaran
- Bantuan Donor

Administrator

- Dashboard Admin
- Kelola jadwal donor dan pendaftar
- Verifikasi akun dan dokumen KTP
- Verifikasi pendaftaran dan pembayaran
- Kelola pengumuman

---

# ⚙ Cara Menjalankan Project

Pastikan PHP, Composer, Node.js, npm, dan MySQL sudah terpasang.

Install dependency

```bash
composer install
npm install
```

Copy file environment

```bash
cp .env.example .env
```

Di Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Buat database MySQL, lalu sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada file `.env`.

Buat application key, migrasikan database, jalankan seeder, dan build asset

```bash
php artisan key:generate
php artisan migrate --seed
npm run build
```

Jalankan server

```bash
php artisan serve
```

Buka browser

```text
http://127.0.0.1:8000
```

Untuk mengembangkan tampilan, jalankan `npm run dev` di terminal terpisah.

---

# 👤 Akun Demo

## Administrator

```text
Email    : admin@donor.test
Password : admin12345
```

## Pendonor Disetujui

```text
Email    : andi@donor.test
Password : donor12345
```

## Pendonor Menunggu Verifikasi

```text
Email    : siti@donor.test
Password : donor12345
```

Akun demo digunakan untuk pengembangan lokal. Ganti atau hapus kredensial demo sebelum aplikasi digunakan di lingkungan produksi.

---

# 📚 Tujuan Pengembangan

Proyek ini dikembangkan sebagai implementasi Sistem Informasi Pendaftaran Donor Darah berbasis web. Sistem dirancang untuk memudahkan masyarakat menemukan jadwal donor serta membantu admin mengelola pendaftaran dan proses verifikasi secara digital.

---

# 📄 Lisensi

Proyek ini dibuat untuk keperluan pembelajaran, tugas akademik, dan pengembangan sistem informasi menggunakan Framework Laravel.

---

## Bantuan AI

- [ChatGPT - percakapan bantuan 1](https://chatgpt.com/share/6b0e9be0-31d0-83ec-982d-cc68b9b98b48)
- [ChatGPT - percakapan bantuan 2](https://chatgpt.com/share/6b0e9bf3-131c-83ec-92d5-452eeb71af61)
- [Codex AI Agent - percakapan 1](https://chatgpt.com/s/cx_6b0ea2ab90388191b73412a5dfb1ec68)
- [Codex AI Agent - percakapan 2](https://chatgpt.com/s/cx_6b0ea2bc45ac819196d3844d5f59ca7d)

---

© 2026 DonorDarah
