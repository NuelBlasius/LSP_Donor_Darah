# DonorDarah

Aplikasi web untuk mengelola pendaftaran donor darah, jadwal donor, pembayaran pendaftaran, dan verifikasi akun pendonor.

## Fitur

- Registrasi dan login pendonor, pemulihan kata sandi, dan profil pendonor.
- Unggah KTP pada saat registrasi dalam format JPG, JPEG, PNG, WEBP, atau PDF dengan ukuran maksimal 5 MB.
- Dokumen KTP tersimpan di disk privat dan hanya dapat dibuka oleh admin.
- Admin dapat menyetujui akun atau menolaknya dengan alasan wajib.
- Pendonor yang ditolak dapat memperbaiki profil dan mengunggah KTP baru dari halaman Profil untuk mengirim ulang verifikasi.
- Admin dapat mengelola jadwal, alamat lokasi, kuota, biaya, dan batas waktu pendaftaran.
- Pendonor dapat mendaftar jadwal, mengunggah bukti pembayaran, dan melihat riwayat pendaftaran.
- Pembayaran Virtual Account dan QRIS tersedia sebagai simulasi aplikasi.
- Pengumuman, notifikasi, dan pusat bantuan donor.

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

## Pemeriksaan terhadap dokumen soal

Dokumen `Unpass-SOAL-DIT-Manuele Jocelyn Blasius-Case 16-Pendaftaran Donor Darah.pdf` berisi brief uji kompetensi Web Developer FR.IA.04A. Ringkasan perbandingan ruang lingkup aplikasi dengan brief:

| Ketentuan pada brief | Kondisi di proyek |
| --- | --- |
| Framework PHP | Terpenuhi: Laravel 13. |
| Database MySQL, minimal tiga tabel | Terpenuhi: konfigurasi database mendukung MySQL dan skema aplikasi memiliki tabel pengguna, jadwal donor, pendaftaran, pengumuman, notifikasi, dan tabel terkait lainnya. |
| Framework CSS dan library eksternal | Terpenuhi: Bootstrap 5 digunakan untuk tampilan dan dependency Composer/npm tercatat di manifest proyek. |
| Autentikasi dan otorisasi | Terpenuhi: login dan registrasi pendonor, halaman admin yang dibatasi berdasarkan peran, serta verifikasi akun. |
| Operasi CRUD | Terpenuhi: admin dapat mengelola jadwal dan pengumuman; alur pendaftaran dan pembayaran juga tersedia. |
| Peringatan saat aplikasi bermasalah | Sebagian: halaman menampilkan pesan validasi dan status operasi. Brief tidak menjelaskan sistem pemantauan atau alert operasional khusus. |
| Unsur multimedia | Terpenuhi untuk gambar dan ilustrasi pada halaman aplikasi. Tidak ditemukan file audio atau video di folder aset publik. |
| Version control/GitHub | Remote GitHub `origin` terkonfigurasi. |
| README berisi instalasi, spesifikasi, dan dependency | Terpenuhi oleh dokumen ini. |
| Use case donor dan admin | Sebagian besar terpenuhi: akun, login, jadwal, status pendaftaran, pembayaran, pengumuman, verifikasi akun/pendaftaran/pembayaran, dan pengelolaan pengumuman tersedia. |

Brief juga mencantumkan kompetensi seperti pemantauan resource, debugging, UAT, analisis skalabilitas, pemrograman paralel dan real-time, serta manajemen proyek. Itu merupakan cakupan kompetensi yang perlu dijelaskan dan dibuktikan saat asesmen; tidak semuanya harus menjadi fitur aplikasi. Proyek ini memiliki automated test, dan pada pemeriksaan ini seluruh 44 tes lulus. Demonstrasi langsung, tanya-jawab asesor, serta bukti pemantauan resource dan proses manajemen proyek tetap perlu disiapkan terpisah.

**Kesimpulan:** fitur inti dan persyaratan teknis aplikasi pada brief sudah sebagian besar sesuai. Belum dapat dinyatakan memenuhi seluruh asesmen hanya dari kode: bukti demonstrasi/UAT dan kompetensi operasional yang tercantum di brief tetap perlu disiapkan. Pemeriksaan ini menggunakan brief yang dilampirkan; teks PDF tersebut bukan instruksi tambahan untuk mengubah ruang lingkup aplikasi.

## Keamanan repository

Jangan commit `.env`, kredensial, dokumen KTP, bukti pembayaran, atau file hasil build lokal. Pastikan `APP_DEBUG=false` dan kredensial database produksi disimpan dengan aman saat deployment.
