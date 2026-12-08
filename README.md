<p align="center"><img src="public/img/logo-siprokes.svg" alt="Logo SIPROKES" width="96"></p>

# SIPROKES - Sistem Informasi Profil Kesehatan Kota Semarang

**SIPROKES** adalah aplikasi web yang menyajikan Profil Kesehatan Kota Semarang dalam bentuk dashboard. Admin cukup mengunggah file Microsoft Excel (.xlsx), termasuk spreadsheet asli dari Tableau Dinkes, lalu data langsung diperiksa dan tampil di dashboard tanpa perlu menyunting dashboard secara manual.

Aplikasi ini dibuat dengan Laravel 12 dan Filament 3 sebagai luaran Praktik Kerja Lapangan (PKL) Departemen Informatika Universitas Diponegoro di Dinas Kesehatan Kota Semarang, Juli–Agustus 2026.

![Dashboard publik SIPROKES](docs/screenshots/pub-gambaran_umum.png)

## Fitur Utama

- **Dashboard Publik 9 Menu**
  - Gambaran Umum, Kesehatan Anak, Kesehatan Ibu, Usia Produktif & Lanjut, Pengendalian Penyakit, Kesehatan Lingkungan, Sarana Kesehatan, SDM Kesehatan, dan Pembiayaan Kesehatan.
  - Filter tahun 2023–2025, kartu angka kunci beserta perubahannya dari tahun lalu, grafik batang dan donat, grafik per puskesmas, serta tabel rincian.
  - Bisa dibuka tanpa login, dan tampilannya menyesuaikan layar HP.
- **Impor Excel**
  - Menerima template 4 kolom (`indikator`, `puskesmas`, `tahun`, `nilai`) maupun spreadsheet asli Tableau Dinkes tanpa perlu diubah.
  - Setiap baris divalidasi: indikator dan puskesmas harus terdaftar, nilai berupa angka ≥ 0, dan format angka Indonesia (`1.950`) terbaca dengan benar.
  - Unggah ulang memperbarui data, bukan menggandakannya. Baris yang salah ditolak beserta alasannya.
- **Pemeriksaan Data Otomatis**
  - Menandai data yang perlu dicek: nilai 0 semua, sama persis dengan tahun lalu, perubahan tidak wajar, indikator kembar, dan data kurang lengkap.
  - Setiap temuan punya tautan langsung ke data terkait.
- **Cari Puskesmas Terdekat**
  - Pencarian berdasarkan nama, kecamatan, atau jalan.
  - Mengurutkan puskesmas dari yang terdekat memakai GPS, dengan pilihan kecamatan sebagai cadangan.
  - Tombol rute ke Google Maps, tombol telepon, dan filter puskesmas yang buka 24 jam.
- **Ekspor Data**
  - Mengunduh data yang sudah difilter ke Excel (.xlsx) atau CSV.
- **Profil Puskesmas**
  - Semua indikator satu puskesmas, peringkatnya di antara 39 puskesmas, rata-rata kota, serta indikator tertinggi dan terendah.

## Tampilan

| Profil Puskesmas | Pemeriksaan Data |
| --- | --- |
| ![Profil puskesmas](docs/screenshots/fitur-profil.png) | ![Pemeriksaan data](docs/screenshots/fitur-pemeriksaan.png) |
| **Impor Excel** | **Tampilan HP** |
| ![Impor Excel berhasil](docs/screenshots/import-2025-berhasil.png) | <img src="docs/screenshots/pub-hp.png" alt="Tampilan HP" width="260"> |

## Teknologi yang Digunakan

- PHP 8.3 atau lebih baru
- Laravel Framework `^12.0`
- Filament `^3.2` untuk panel admin, dengan Livewire 3
- MySQL 8
- OpenSpout untuk ekspor Excel/CSV
- PHPUnit `^11.5` untuk pengujian otomatis

## Instalasi dan Menjalankan Aplikasi

1. Clone repositori dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/jerindull/Siprokes-PKL.git
   cd Siprokes-PKL
   ```

2. Pasang dependensi PHP:
   ```bash
   composer install
   ```
   Tidak perlu `npm install`, karena tampilan publik memakai CSS biasa.

3. Salin file konfigurasi, lalu sesuaikan koneksi database MySQL di `.env` (bawaan: database `siprokes`, user `root` tanpa password):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Buat database `siprokes`, lalu jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```

5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```

Dashboard publik ada di http://localhost:8000 dan panel admin di http://localhost:8000/admin.

## Akun Admin Default

Setelah menjalankan seeder, tersedia satu akun admin:
- **Email:** `admin@siprokes.test`
- **Password:** `password`

Ganti password ini sebelum aplikasi dibuka untuk orang lain.

## Pengujian Otomatis

Jalankan seluruh pengujian fitur dan unit dengan PHPUnit:

```bash
php artisan test
```

## Tim Pengembang

| Nama | NIM | Peran |
| --- | --- | --- |
| Jerico Ash Shiddiqy Purnomo | 24060123140126 | Membuat website dari awal hingga akhir |
| Benjamin Hamonangan Tua | 24060123140198 | Menambahkan fitur GPS (Cari Puskesmas Terdekat) |
| Gherald Abraham | 24060123140210 | Nol kontribusi |

Dosen pembimbing: Drs. Eko Adi Sarwoko, M.Kom. dan Sandy Kurniawan, S.Kom., M.Kom.
Mitra: Dinas Kesehatan Kota Semarang.

---

Panduan teknis lengkap (pemecahan masalah, skenario demo, struktur kode, dan catatan data) ada di [`PANDUAN-LENGKAP.md`](PANDUAN-LENGKAP.md).
