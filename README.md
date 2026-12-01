# DonorDarah

Aplikasi web untuk mengelola pendaftaran donor darah, jadwal donor, pembayaran pendaftaran, dan verifikasi akun pendonor.

## Fitur

- Akun pendonor: registrasi, login, pemulihan kata sandi, dan pengelolaan profil.
- Verifikasi identitas dengan unggahan KTP JPG, JPEG, PNG, WEBP, atau PDF maksimal 5 MB. Dokumen disimpan secara privat dan hanya dapat dilihat admin.
- Verifikasi akun oleh admin. Penolakan wajib disertai alasan; pendonor dapat memperbaiki profil dan mengirim KTP baru.
- Jadwal donor dengan alamat, tautan Google Maps opsional, tanggal, jam, kuota, biaya, dan batas waktu pendaftaran.
- Pendaftaran donor, status pendaftaran, riwayat, notifikasi, dan pengumuman.
- Pembayaran simulasi Virtual Account atau QRIS, unggah bukti pembayaran JPG, PNG, atau WEBP maksimal 2 MB, serta verifikasi pembayaran oleh admin.
- Pusat bantuan untuk pertanyaan umum seputar persiapan, proses, dan perawatan setelah donor.
- Panel admin untuk mengelola jadwal dan pengumuman serta memverifikasi akun, pendaftaran, dan pembayaran.

## Cara Menggunakan Website

### Pendonor

1. Buka halaman **Layanan & Jadwal Donor** untuk melihat jadwal yang tersedia, alamat, tanggal, jam, kuota, biaya, dan waktu penutupan pendaftaran. Alamat membuka Google Maps jika admin memasukkan tautannya.
2. Buat akun melalui menu **Daftar**. Lengkapi data diri dan unggah KTP. Setelah registrasi, masuk menggunakan email dan kata sandi.
3. Tunggu verifikasi akun dari admin. Jika akun ditolak, buka **Profil**, baca alasan penolakan, perbaiki data, lalu unggah KTP baru untuk mengirim ulang verifikasi.
4. Setelah akun disetujui, pilih jadwal yang masih dibuka dan tekan **Daftar Jadwal Ini**. Periksa data diri dan jadwal sebelum mengirim pendaftaran.
5. Pantau status pendaftaran melalui **Dashboard** atau **Riwayat Pendaftaran**. Pembayaran tersedia setelah admin menyetujui pendaftaran.
6. Pada halaman pembayaran, pilih Virtual Account atau QRIS. Gunakan tombol salin untuk nomor Virtual Account atau tombol unduh untuk gambar QRIS. Unggah bukti pembayaran sesuai format dan batas ukuran yang tertera, lalu kirim untuk diverifikasi admin. Metode dan kode pembayaran pada aplikasi ini merupakan simulasi.
7. Periksa status pembayaran dan alasan penolakan, jika ada, pada riwayat pendaftaran. Gunakan menu **Bantuan Donor** untuk membaca informasi umum atau bertanya kepada asisten donor.

### Admin

1. Masuk menggunakan akun admin, lalu gunakan dashboard untuk melihat ringkasan akun, pendaftaran, dan pembayaran yang menunggu.
2. Buka **Verifikasi Akun** untuk memeriksa data pendonor dan melihat KTP. Setujui akun atau isi alasan penolakan sebelum menolaknya.
3. Buka **Jadwal Donor** untuk menambah, mengubah, atau menghapus jadwal. Admin dapat mengatur alamat, tautan Google Maps, tanggal dan jam kegiatan, kuota, biaya, serta tanggal dan waktu penutupan pendaftaran. Batas penutupan dapat diedit untuk memperpanjang pendaftaran, termasuk setelah batas sebelumnya terlewati.
4. Pilih jadwal untuk melihat pendaftar. Buka detail pendaftaran untuk memeriksa data dan bukti pembayaran, lalu perbarui status pendaftaran atau pembayaran. Jika menolak, berikan alasan agar pendonor mengetahui hal yang perlu diperbaiki.
5. Buka **Pengumuman** untuk membuat, mengubah, atau menghapus informasi yang ditampilkan pada dashboard pendonor.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- MySQL
- Node.js dan npm
- Bootstrap 5 dan Vite

## Menjalankan secara lokal

Pastikan PHP, Composer, Node.js, npm, dan MySQL sudah tersedia.

1. Pasang dependency:

   ```bash
   composer install
   npm install
   ```

2. Buat file `.env` dari contoh:

   ```bash
   cp .env.example .env
   ```

   Di Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Buat database MySQL, lalu atur `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env`.

4. Buat application key, jalankan migrasi dan data demo, lalu build asset:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   npm run build
   ```

5. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

Untuk mengembangkan tampilan sambil menjalankan aplikasi, gunakan `npm run dev` pada terminal terpisah.

## Akun demo

Seeder membuat akun berikut:

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | `admin@donor.test` | `admin12345` |
| Pendonor disetujui | `andi@donor.test` | `donor12345` |
| Pendonor menunggu verifikasi | `siti@donor.test` | `donor12345` |

Akun demo hanya untuk pengembangan lokal. Ganti atau hapus kredensial demo sebelum aplikasi digunakan di lingkungan produksi.

## Pengujian dan pemeriksaan format

Jalankan seluruh pengujian:

```bash
php artisan test
```

Build asset frontend:

```bash
npm run build
```

Rapikan format PHP:

```bash
vendor/bin/pint --dirty --format agent
```

## Catatan dokumen KTP

File KTP disimpan pada disk `local` Laravel di direktori privat, tidak dipublikasikan melalui `public/storage`. Admin yang sudah login dapat melihat dokumen melalui halaman verifikasi akun. Jangan memindahkan dokumen identitas ke disk publik.

## Bantuan AI

- [ChatGPT — percakapan bantuan 1](https://chatgpt.com/share/6b0e9be0-31d0-83ec-982d-cc68b9b98b48)
- [ChatGPT — percakapan bantuan 2](https://chatgpt.com/share/6b0e9bf3-131c-83ec-92d5-452eeb71af61)
- [Codex AI Agent — percakapan 1](https://chatgpt.com/s/cx_6b0ea2ab90388191b73412a5dfb1ec68)
- [Codex AI Agent — percakapan 2](https://chatgpt.com/s/cx_6b0ea2bc45ac819196d3844d5f59ca7d)

## Keamanan repository

Jangan commit `.env`, kredensial, dokumen KTP, bukti pembayaran, atau file hasil build lokal. Pastikan `APP_DEBUG=false` dan kredensial database produksi disimpan dengan aman saat deployment.
