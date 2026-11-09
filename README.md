# SIPROKES – Sistem Informasi Profil Kesehatan Kota Semarang

Web untuk menyajikan **Profil Kesehatan Kota Semarang** dalam bentuk dashboard.
Data diperbarui oleh admin cukup dengan **upload file CSV** (bisa disimpan dari Excel),
tanpa perlu mengedit dashboard secara manual seperti di Tableau.

Dibuat dengan **Laravel 12** dan **Filament 3** (panel admin).

Data yang dimuat adalah **Profil Kesehatan Kota Semarang 2023–2025** (39 puskesmas, 285 indikator, 12.687 baris data)
hasil konversi 67 spreadsheet Dinkes dari tiga anggota tim. Proses dan catatan datanya ada di [`tools/laporan_konversi.md`](tools/laporan_konversi.md).

![Dashboard publik](docs/screenshots/pub-gambaran_umum.png)

---

## Fitur

| Bagian | Fitur |
| --- | --- |
| **Dashboard publik** (`/`) | Sembilan menu: Gambaran Umum, Kesehatan Anak, Kesehatan Ibu, Usia Produktif & Lanjut (bagian Kesehatan Keluarga), Pengendalian Penyakit, Kesehatan Lingkungan, Sarana Kesehatan, SDM Kesehatan, Pembiayaan Kesehatan · filter tahun 2023–2025 · kartu angka dengan perubahan dari tahun lalu · grafik batang & donat · grafik per puskesmas dengan pilihan indikator · tabel rincian |
| **Profil puskesmas** (`/puskesmas`) | Daftar 39 puskesmas per kecamatan · profil satu puskesmas berisi semua indikatornya dari seluruh menu, perubahan dari tahun lalu, urutan dari 39 puskesmas, rata-rata kota, serta indikator tertinggi/terendah |
| **Mode Expo** (`/?mode=expo`) | Dashboard bergulir sendiri dan berganti menu, diselingi profil puskesmas acak · berhenti 20 detik saat disentuh · Esc untuk keluar |
| **Panel admin** (`/admin`) | Login · kelola data kesehatan, puskesmas, indikator · **Import CSV** dengan validasi per baris · **Ekspor** ke Excel/CSV · widget kelengkapan data |
| **Pemeriksaan Data** (`/admin/pemeriksaan-data`) | Pemeriksaan kualitas data otomatis: semua bernilai 0, sama persis dengan tahun lalu, perubahan tidak wajar, dua indikator yang isinya sama, data kurang lengkap · tautan langsung ke data terkait · jumlah temuan tampil di menu samping |
| **Validasi import** | Indikator dan puskesmas harus terdaftar · nilai harus angka ≥ 0 · indikator per puskesmas wajib diisi nama puskesmas · upload ulang = **update**, bukan data dobel · terima format angka Indonesia (`1.950`) dan pemisah `;` dari Excel Indonesia |
| **Bisa jalan offline** | Dashboard publik tidak memakai CDN, jadi tetap tampil tanpa internet (aman untuk expo) |

---

## Cara Menjalankan (Laragon / XAMPP)

Kebutuhan: **PHP 8.3+**, **Composer**, **MySQL**. Ekstensi PHP `intl` dan `zip` harus aktif.
Di XAMPP, aktifkan dengan menghapus tanda `;` di depan `extension=intl` dan `extension=zip` pada `php.ini`.

```bash
# 1. Masuk ke folder proyek lalu install dependensi
composer install

# 2. Siapkan file konfigurasi
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate

# 3. Buat database bernama "siprokes" di phpMyAdmin, lalu sesuaikan DB_USERNAME/DB_PASSWORD di .env

# 4. Buat tabel + isi data Profil Kesehatan 2023–2025 + akun admin
php artisan migrate --seed

# 5. Jalankan
php artisan serve
```

Buka:
- Dashboard publik: http://localhost:8000
- Panel admin: http://localhost:8000/admin
  - Email: `admin@siprokes.test`
  - Password: `password`

> **Ganti password admin** sebelum dipakai di luar laptop sendiri.

Tidak perlu `npm install`, karena dashboard memakai CSS biasa di `public/css/siprokes.css`.

---

## Format File CSV untuk Import

| indikator | puskesmas | tahun | nilai |
| --- | --- | --- | --- |
| Lahir Hidup | Kedungmundu | 2025 | 1326 |
| Lahir Hidup | Bangetayu | 2025 | 1306 |
| Apotek | | 2025 | 420 |

- **indikator**: nama persis seperti di menu *Master Data → Indikator*.
- **puskesmas**: nama puskesmas. **Kosongkan** untuk indikator tingkat kota, misalnya Apotek atau Anggaran APBN.
- Dari Excel: *File → Save As → CSV (Comma delimited)*.

Contoh file ada di folder `contoh-csv/`:

| File | Isi |
| --- | --- |
| `template-import.csv` | Template berisi beberapa contoh baris |
| `profil-kesehatan-2023.csv`, `-2024.csv`, `-2025.csv` | Data lengkap per tahun, siap diupload |
| `contoh-data-salah.csv` | Data dengan kesalahan, untuk demo validasi (1 berhasil, 6 ditolak beserta alasannya) |

---

## Skenario Demo Expo (± 2 menit)

Skenario ini sama persis dengan tugas PKL: memperbarui Profil Kesehatan dari data 2024 ke 2025.

**Sebelum expo**, jalankan:

```bash
php artisan siprokes:demo
```

Perintah ini mengosongkan database, lalu mengisinya dengan data **2023–2024 saja**.

**Saat demo:**
1. Buka dashboard publik. Tunjukkan bahwa tahun terbaru masih **2024**.
2. Masuk **/admin → Data Kesehatan → Import CSV**, lalu upload `contoh-csv/profil-kesehatan-2025.csv`.
3. Sekitar 8 detik kemudian muncul notifikasi "4.983 baris berhasil diimpor".
4. Kembali ke dashboard publik dan pilih **Tahun 2025**. Semua menu langsung menampilkan data 2025 beserta perbandingannya dengan 2024.
5. Bonus: upload `contoh-data-salah.csv`, lalu tunjukkan baris yang ditolak beserta alasannya (fitur validasi).
6. Buka **Pemeriksaan Data** di admin untuk menunjukkan data yang perlu dikonfirmasi, lalu **Profil Puskesmas** di dashboard.

Saat stand tidak dioperasikan, buka `http://localhost:8000/?mode=expo` lalu tekan **F11** (layar penuh).
Dashboard akan bergulir dan berganti menu sendiri. Tekan **Esc** untuk keluar.

Untuk kembali ke data lengkap 2023–2025: `php artisan migrate:fresh --seed`.

---

## Struktur Kode Penting

```
app/
├── Models/                      Puskesmas, Indikator, DataKesehatan
├── Http/Controllers/
│   ├── DashboardController.php  Logika dashboard publik (filter tahun, menu, total, perubahan)
│   └── ProfilPuskesmasController.php  Daftar dan profil puskesmas
├── Filament/
│   ├── Resources/               Halaman admin: DataKesehatan, Puskesmas, Indikator
│   ├── Imports/                 DataKesehatanImporter: aturan import CSV & validasi
│   ├── Exports/                 DataKesehatanExporter: ekspor Excel/CSV
│   ├── Pages/                   Halaman Pemeriksaan Data
│   └── Widgets/                 Kartu ringkasan & grafik kelengkapan data
├── Support/Angka.php            Format angka Indonesia (1.950 · Rp1,3 triliun)
├── Support/PemeriksaanData.php  Aturan pemeriksaan kualitas data otomatis
└── Jobs/                        Penyesuaian job import/ekspor (lihat catatan teknis)
database/
├── migrations/                  Struktur tabel
├── data/                        puskesmas.csv, indikator.csv, profil_kesehatan.csv (hasil konversi)
└── seeders/                     Memasukkan file di database/data ke database
tools/
├── konversi_spreadsheet.py      Skrip konversi spreadsheet Tableau Dinkes → format SIPROKES
├── laporan_konversi.md          Perbaikan yang dilakukan + data yang perlu dikonfirmasi
└── perbaikan_titik_ribuan.txt   Daftar 84 angka yang diperbaiki
resources/views/
├── layouts/publik.blade.php     Kerangka halaman publik (kepala, kaki)
├── dashboard.blade.php          Tampilan dashboard publik
├── puskesmas/                   Daftar & profil puskesmas
└── partials/                    Grafik batang & donat, Mode Expo (HTML/CSS/JS, tanpa library)
public/css/siprokes.css          Gaya tampilan dashboard publik
tests/                           87 pengujian otomatis, termasuk 70 skenario Black Box (php artisan test)
```

### Desain Database

```
puskesmas (id, nama, kecamatan)
indikators (id, menu, sub_menu, nama, satuan, tingkat, urutan)
data_kesehatans (id, indikator_id → indikators, puskesmas_id → puskesmas [boleh kosong], tahun, nilai)
    unik: (indikator_id, puskesmas_id, tahun)
```

Semua angka disimpan di **satu tabel** `data_kesehatans`. Untuk menambah indikator baru, cukup tambahkan
lewat menu *Indikator* di admin. Indikator itu otomatis muncul di dashboard, tanpa perlu mengubah kode atau membuat tabel baru.

---

## Sumber Data & Cara Memperbarui

Data berasal dari 67 spreadsheet Profil Kesehatan (format Tableau) Dinas Kesehatan Kota Semarang, yang
dikonversi dengan `tools/konversi_spreadsheet.py`. Konversi ini sekaligus memperbaiki penulisan nama puskesmas
dan kecamatan, serta angka yang titik ribuannya terbaca sebagai desimal.

Kalau spreadsheet diperbarui, jalankan konversi ulang:

```bash
pip install openpyxl
python tools/konversi_spreadsheet.py "C:\folder\spreadsheet"
php artisan migrate:fresh --seed
```

**Sebelum ditampilkan di expo:**
- Baca `tools/laporan_konversi.md` bagian B dan konfirmasi temuan datanya ke pembimbing lapangan.
- Pastikan sudah ada izin dari Dinas Kesehatan untuk memakai data ini.

Data rumah sakit (BOR, BTO, TOI, ALOS, GDR, NDR) belum dimasukkan, karena datanya per rumah sakit, bukan per puskesmas.

---

## Pengujian

```bash
php artisan test
```

Pengujian yang tersedia:
- Dashboard tampil untuk semua menu dan tetap tampil walaupun data kosong.
- **Angka di database sama dengan dashboard Tableau Dinkes.** Contohnya lahir hidup 2025 = 17.531, BBLR Tlogosari Kulon = 48,
  IMD Bangetayu = 985, apotek = 420, kunjungan rawat jalan = 3.483.198.
- Total di dashboard sama dengan jumlah data per puskesmas.
- Import: baris valid tersimpan, upload ulang memperbarui data, format angka Indonesia terbaca,
  dan baris salah (indikator salah ketik, nilai negatif, puskesmas kosong/tidak sesuai) ditolak.
- Profil puskesmas, pemeriksaan kualitas data (contoh: hepatitis ibu hamil 2025 naik dari 215 ke 19.075 terdeteksi), dan Mode Expo.

---

## Catatan Teknis

- **Antrean (queue)** diatur `QUEUE_CONNECTION=sync`, jadi import langsung diproses tanpa perlu
  menjalankan `php artisan queue:work`. Ini cukup untuk file berukuran ratusan sampai beberapa ribu baris.
- Job import/ekspor bawaan Filament melakukan login ulang yang mengganti sesi. Pada mode `sync`, hal ini
  bisa memunculkan error **419 Page Expired**. Masalah ini diatasi dengan `app/Jobs/TanpaGantiSesi.php`.
- Avatar admin memakai inisial buatan sendiri (`app/Filament/AvatarInisial.php`), jadi tidak bergantung pada internet.
- Font Plus Jakarta Sans diambil dari Google Fonts. Kalau offline, otomatis memakai font bawaan sistem.

---

## Ide Pengembangan Lanjutan

- Menambahkan data rumah sakit (BOR, ALOS, dan lainnya).
- Membuat peta sebaran per kecamatan (Leaflet + GeoJSON kecamatan Kota Semarang).
- Menambahkan target/capaian SPM per indikator dengan warna merah–kuning–hijau.
- Menambahkan aturan pemeriksaan data antarindikator (misalnya cakupan melebihi sasaran).
- Menambahkan ekspor dashboard ke PDF.
