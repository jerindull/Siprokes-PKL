<p align="center"><img src="public/img/logo-siprokes.svg" alt="Logo SIPROKES" width="96"></p>

# SIPROKES – Sistem Informasi Profil Kesehatan Kota Semarang

Web untuk menyajikan **Profil Kesehatan Kota Semarang** dalam bentuk dashboard.
Data diperbarui oleh admin cukup dengan **upload file Microsoft Excel (.xlsx)**, bahkan langsung spreadsheet asli dari Tableau Dinkes,
tanpa perlu mengedit dashboard secara manual seperti di Tableau.

Dibuat dengan **Laravel 12** dan **Filament 3** (panel admin) sebagai luaran Praktik Kerja Lapangan (PKL)
Informatika Universitas Diponegoro di Dinas Kesehatan Kota Semarang, Juli–Agustus 2026.

Data yang dimuat adalah **Profil Kesehatan Kota Semarang 2023–2025** (39 puskesmas, 285 indikator, 12.687 baris data)
hasil konversi 67 spreadsheet Dinkes dari tiga anggota tim. Proses dan catatan datanya ada di [`tools/laporan_konversi.md`](tools/laporan_konversi.md).

![Dashboard publik](docs/screenshots/pub-gambaran_umum.png)

---

## Daftar Isi

- [Fitur](#fitur)
- [Cari Puskesmas Terdekat](#cari-puskesmas-terdekat)
- [Tampilan](#tampilan)
- [Cara Menjalankan](#cara-menjalankan)
- [Kalau Ada Masalah](#kalau-ada-masalah)
- [Import Data dari Excel](#import-data-dari-excel)
- [Skenario Demo Expo](#skenario-demo-expo--2-menit)
- [Struktur Kode Penting](#struktur-kode-penting)
- [Sumber Data & Cara Memperbarui](#sumber-data--cara-memperbarui)
- [Pengujian](#pengujian)
- [Catatan Teknis](#catatan-teknis)
- [Tim & Cara Kerja Bersama](#tim--cara-kerja-bersama)
- [Rencana Pengembangan](#rencana-pengembangan)

---

## Fitur

| Bagian | Fitur |
| --- | --- |
| **Dashboard publik** (`/`) | Sembilan menu: Gambaran Umum, Kesehatan Anak, Kesehatan Ibu, Usia Produktif & Lanjut (bagian Kesehatan Keluarga), Pengendalian Penyakit, Kesehatan Lingkungan, Sarana Kesehatan, SDM Kesehatan, Pembiayaan Kesehatan · filter tahun 2023–2025 · kartu angka dengan perubahan dari tahun lalu · grafik batang & donat · grafik per puskesmas dengan pilihan indikator · tabel rincian |
| **Warna per menu** | Setiap menu punya warna sendiri (kepala halaman, tombol menu, dan grafik ikut berganti) · tombol menu tersusun 2 baris × 5 kolom yang sama besar |
| **Profil puskesmas** (`/puskesmas`) | Daftar 39 puskesmas per kecamatan dengan pencarian · profil satu puskesmas berisi semua indikatornya dari seluruh menu, perubahan dari tahun lalu, urutan dari 39 puskesmas, rata-rata kota, serta indikator tertinggi/terendah |
| **Mode Expo** (`/?mode=expo`) | Dashboard bergulir sendiri dan berganti menu, diselingi profil puskesmas acak · berhenti 20 detik saat disentuh · Esc untuk keluar |
| **Panel admin** (`/admin`) | Login · kelola data kesehatan, puskesmas, indikator · **Import Excel (.xlsx)**: template 4 kolom atau spreadsheet asli Tableau Dinkes, dengan validasi per baris · **Ekspor** ke Excel/CSV · widget kelengkapan data |
| **Pemeriksaan Data** (`/admin/pemeriksaan-data`) | Pemeriksaan kualitas data otomatis: semua bernilai 0, sama persis dengan tahun lalu, perubahan tidak wajar, dua indikator yang isinya sama, data kurang lengkap · tautan langsung ke data terkait · jumlah temuan tampil di menu samping |
| **Validasi import** | Indikator dan puskesmas harus terdaftar · nilai harus angka ≥ 0 · indikator per puskesmas wajib diisi nama puskesmas · upload ulang = **update**, bukan data dobel · terima format angka Indonesia (`1.950`) · hanya file .xlsx (CSV dan .xls ditolak dengan pesan yang jelas) |
| **Cari Puskesmas** (`/cari-puskesmas`) | Cari puskesmas berdasarkan nama/kecamatan/jalan · tombol **Puskesmas terdekat dari lokasi saya** (pakai GPS HP/laptop, diurutkan dari yang terdekat) · cadangan **pilih kecamatan** kalau GPS tidak bisa dipakai · tombol **Rute** ke Google Maps · tombol **Telepon** · filter **buka 24 jam** · data lokasi bisa diubah admin di menu Puskesmas |
| **Bisa jalan offline** | Dashboard publik tidak memakai CDN, jadi tetap tampil tanpa internet (aman untuk expo) |
| **Tampilan ponsel** | Semua halaman publik menyesuaikan layar HP; tombol menu bisa digeser ke samping |

---

## Cari Puskesmas Terdekat

Halaman `/cari-puskesmas` (tombol **Cari Puskesmas** di header dashboard) membantu warga menemukan puskesmas, misalnya saat ada korban kecelakaan di jalan:

1. **Cari nama** puskesmas, kecamatan, atau nama jalan. Daftar tersaring langsung saat mengetik.
2. Klik **Puskesmas terdekat dari lokasi saya**. Browser meminta izin lokasi, lalu daftar diurutkan dari yang terdekat (jarak garis lurus, rumus haversine) dan puskesmas terdekat ditandai.
3. Klik **Rute**: Google Maps terbuka dengan rute dari lokasi Anda ke puskesmas itu (tanpa API key).
4. Kalau lokasi GPS tidak bisa diambil, **pilih kecamatan** di samping (atau di bawah) tombol. Daftar diurutkan dari titik tengah kecamatan itu (perkiraan).
5. Centang **Hanya yang buka 24 jam** untuk keadaan darurat.

Catatan penting:
- **Lokasi hanya bisa diambil di `https://` atau `localhost`** (aturan keamanan browser). Di laptop sendiri (`http://localhost:8000`) langsung jalan. Kalau dibuka dari HP lewat IP laptop (`http://192.168.x.x:8000`), browser **menolak** memberi lokasi. Halaman otomatis mengarahkan pengunjung ke **pilihan kecamatan**, dan tombol **Rute** tetap memakai GPS HP sendiri karena rutenya dibuka di aplikasi Google Maps. Kalau ingin tombol lokasi tetap jalan di HP, buka lewat alamat https, misalnya tunnel `cloudflared tunnel --url http://localhost:8000` atau `ngrok http 8000`. Tunnel membuat situs bisa dibuka siapa saja yang tahu alamatnya, jadi matikan setelah demo.
- Data lokasi ada di `database/data/puskesmas.csv` (kolom `alamat, latitude, longitude, telepon, rawat_inap, layanan_24_jam`). Koordinat dan telepon diambil dari Google Maps & OpenStreetMap (November 2026); telepon yang kosong diisi dari [daftar telepon puskesmas PPID Kota Semarang](https://ppid.semarangkota.go.id/kb/daftar-puskesmas-di-kota-semarang/) (2022). **Buka 24 jam** = 10 puskesmas rawat inap yang [diumumkan Dinkes Kota Semarang](https://dinkes.semarangkota.go.id/content/post/309) tetap buka 24 jam (2022).
- Data yang sumbernya berbeda-beda (telepon dan alamat) tercatat di **`docs/cek-data-puskesmas.xlsx`**. Bawa ke Dinkes, isi kolom kuning, lalu perbaiki lewat **Admin → Puskesmas → Ubah**.
- Database yang sudah ada cukup diperbarui dengan:
  ```bash
  php artisan migrate
  php artisan db:seed --class=PuskesmasSeeder
  ```

---

## Tampilan

**Warna tiap menu dashboard**

| Menu | Warna | Menu | Warna |
| --- | --- | --- | --- |
| Gambaran Umum | Merah | Pengendalian Penyakit | Ungu |
| Kesehatan Anak | Biru langit | Kesehatan Lingkungan | Hijau |
| Kesehatan Ibu | Merah muda | Sarana Kesehatan | Hijau toska |
| Usia Produktif & Lanjut | Oranye | SDM Kesehatan | Biru nila |
| | | Pembiayaan Kesehatan | Cokelat keemasan |

![Sembilan menu dengan warnanya masing-masing](docs/screenshots/tema-warna.png)

| Profil puskesmas | Pemeriksaan Data (admin) |
| --- | --- |
| ![Profil puskesmas](docs/screenshots/fitur-profil.png) | ![Pemeriksaan data](docs/screenshots/fitur-pemeriksaan.png) |
| **Mode Expo** | **Tampilan HP** |
| ![Mode Expo](docs/screenshots/fitur-expo.png) | <img src="docs/screenshots/pub-hp.png" alt="Tampilan HP" width="260"> |

---

## Cara Menjalankan

Panduan lengkap bergambar: [`docs/Panduan Menjalankan SIPROKES.pdf`](docs/Panduan%20Menjalankan%20SIPROKES.pdf).

**Kebutuhan:**
- **PHP 8.3** atau lebih baru. PHP 8.0 bawaan XAMPP dan PHP 8.1 bawaan Laragon 6 **tidak bisa** dipakai.
- **Composer** dan **MySQL** (dari Laragon atau XAMPP).
- Ekstensi PHP `intl`, `zip`, `gd`, `fileinfo`, `pdo_mysql` aktif.

```bash
# 1. Masuk ke folder proyek lalu install dependensi
composer install

# 2. Siapkan file konfigurasi
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate

# 3. Buat database bernama "siprokes" di phpMyAdmin / HeidiSQL
#    (bawaan .env: user root tanpa password, sama dengan Laragon dan XAMPP)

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

> **Ganti password admin** sebelum web dipakai di expo atau dibuka orang lain.

Tidak perlu `npm install`, karena dashboard memakai CSS biasa di `public/css/siprokes.css`.
Apache juga tidak dipakai; web dijalankan dengan `php artisan serve`.

---

## Kalau Ada Masalah

| Pesan / gejala | Penyebab & cara mengatasi |
| --- | --- |
| `Your Composer dependencies require a PHP version ">= 8.3.0". You are running 8.0.30` (atau 8.1.x) | Terminal memakai PHP lama. Pasang **PHP 8.3 VS16 x64 Thread Safe (zip)** dari windows.php.net, ekstrak ke `C:\laragon\bin\php\`, lalu pilih di Laragon: *klik kanan → PHP → Version*. Tutup terminal, buka yang baru, cek `php -v`. |
| Terminal VS Code masih memakai PHP XAMPP | Buat `.vscode/settings.json` berisi `"terminal.integrated.env.windows": { "PATH": "C:\\laragon\\bin\\php\\php-8.3.xx-Win32-vs16-x64;${env:PATH}" }`, lalu buka terminal baru. |
| Laragon 7 meminta lisensi | Pakai **Laragon 6.0.0** (versi gratis terakhir) dari [rilis resmi di GitHub](https://github.com/leokhoa/laragon/releases/tag/6.0.0), lalu tambahkan PHP 8.3 seperti di atas. |
| `httpd.exe – Entry Point Not Found ... php_curl.dll` | Apache bawaan Laragon 6 tidak cocok dengan PHP 8.3. Aman diabaikan karena SIPROKES tidak memakai Apache. Nyalakan **MySQL saja**, jangan *Start All*. |
| Login admin: *These credentials do not match* | Database belum diisi. Jalankan `php artisan migrate:fresh --seed`. |
| Tampilan tidak berubah setelah update | Tekan **Ctrl+F5** dan jalankan `php artisan view:clear`. |
| Tes UJ-29 gagal: *impor satu tahun < 30 detik* | Impornya tetap benar; komputer sedang lambat menjalankan PHP. Aktifkan OPcache di `php.ini` (`zend_extension=opcache` dan `opcache.enable_cli=1`), tambahkan `C:\laragon` ke pengecualian Windows Defender, colokkan charger, lalu jalankan ulang `php artisan test --filter=uj29`. |

---

## Import Data dari Excel

Tombol **Import Excel** di *Admin → Data Kesehatan* hanya menerima file **Microsoft Excel (.xlsx)**, dalam dua bentuk:

**1. Spreadsheet asli dari Tableau Dinkes.** Upload apa adanya, satu per satu, **tanpa mengganti nama file**
(misalnya `Sheet1 (JUMLAH KELAHIRAN BAYI MENURUT JENIS KELAMIN, KECAMATAN, DAN PUSKESMAS)_Sheet1.xlsx`).
SIPROKES mengenali jenis file dari namanya, lalu mengubahnya ke indikator SIPROKES dengan aturan yang sama seperti
konversi awal: nama puskesmas/kecamatan yang salah tulis diseragamkan, angka yang titik ribuannya terbaca sebagai
desimal diperbaiki, kolom yang tertukar ditangani, dan laki-laki + perempuan dijumlahkan.
- Ada 50 file yang dipakai. 16 file lain (total kota, data rumah sakit BOR/GDR, dan sebagainya) ditolak dengan alasannya.
- File Kesehatan Lingkungan tidak punya kolom Tahun: blok data pertama dianggap tahun 2024, blok berikutnya 2025, dan seterusnya.
- Hasil konversi ke-50 file diuji sama persis dengan data awal (12.687 baris, tidak ada yang berbeda).

**2. Template 4 kolom** (bisa diunduh dari tautan *Unduh template Excel* di jendela import):

| indikator | puskesmas | tahun | nilai |
| --- | --- | --- | --- |
| Lahir Hidup | Kedungmundu | 2025 | 1326 |
| Lahir Hidup | Bangetayu | 2025 | 1306 |
| Apotek | | 2025 | 420 |

- **indikator**: nama persis seperti di menu *Master Data → Indikator*.
- **puskesmas**: nama puskesmas. **Kosongkan** untuk indikator tingkat kota, misalnya Apotek atau Anggaran APBN.
- Sistem membaca sheet yang baris pertamanya berisi kolom `indikator`, jadi sheet catatan lain di file yang sama tidak mengganggu.

Apa pun bentuknya, setiap baris diperiksa (indikator dan puskesmas terdaftar, nilai angka ≥ 0, tahun wajar) dan
upload ulang memperbarui data, bukan menggandakan. File `.csv` dan `.xls` (Excel 97–2003) ditolak; buka di Excel lalu
simpan sebagai *Excel Workbook (.xlsx)*.

Contoh file ada di folder `contoh-excel/`:

| File | Isi |
| --- | --- |
| `tableau/` | 66 spreadsheet asli Profil Kesehatan dari Tableau Dinkes (per menu), siap diupload. Nama filenya dipendekkan supaya tidak kena batas panjang path di Windows; nama aslinya ada di `tableau/daftar-nama-asli.csv`. SIPROKES mengenali file dari potongan namanya, jadi file dengan nama asli dari Tableau juga diterima. |
| `template-import.xlsx` | Template 4 kolom berisi beberapa contoh baris |
| `profil-kesehatan-2023.xlsx`, `-2024.xlsx`, `-2025.xlsx` | Data lengkap per tahun dalam template 4 kolom |
| `contoh-data-salah.xlsx` | Data dengan kesalahan, untuk demo validasi (1 berhasil, 6 ditolak beserta alasannya) |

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
2. Masuk **/admin → Data Kesehatan → Import Excel**, lalu upload `contoh-excel/profil-kesehatan-2025.xlsx`.
   Atau tunjukkan upload spreadsheet asli Tableau, misalnya `contoh-excel/tableau/anak/jumlah kelahiran bayi.xlsx`.
3. Beberapa detik kemudian muncul notifikasi "4.983 baris berhasil diimpor".
4. Kembali ke dashboard publik dan pilih **Tahun 2025**. Semua menu langsung menampilkan data 2025 beserta perbandingannya dengan 2024.
5. Bonus: upload `contoh-excel/contoh-data-salah.xlsx`, lalu tunjukkan baris yang ditolak beserta alasannya (fitur validasi).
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
│   ├── ProfilPuskesmasController.php  Daftar dan profil puskesmas
│   └── CariPuskesmasController.php    Cari puskesmas & puskesmas terdekat
├── Filament/
│   ├── Resources/               Halaman admin: DataKesehatan, Puskesmas, Indikator
│   ├── Actions/                 ImportExcelAction: tombol Import Excel (hanya .xlsx)
│   ├── Imports/                 DataKesehatanImporter: aturan validasi tiap baris
│   ├── Exports/                 DataKesehatanExporter: ekspor Excel/CSV
│   ├── Pages/                   Halaman Pemeriksaan Data
│   └── Widgets/                 Kartu ringkasan & grafik kelengkapan data
├── Support/Angka.php            Format angka Indonesia (1.950 · Rp1,3 triliun)
├── Support/IkonMenu.php         Ikon sembilan menu
├── Support/PemeriksaanData.php  Aturan pemeriksaan kualitas data otomatis
├── Support/BacaXlsx.php         Pembaca file Excel (.xlsx)
├── Support/KonversiTableau.php  Aturan konversi spreadsheet asli Tableau Dinkes (padanan tools/konversi_spreadsheet.py)
├── Http/Controllers/UnggahFileLivewire.php  Upload file bernama panjang (nama file Tableau sampai ±170 karakter)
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
├── layouts/publik.blade.php     Kerangka halaman publik (kepala, kaki, warna menu)
├── dashboard.blade.php          Tampilan dashboard publik
├── puskesmas/                   Daftar & profil puskesmas
├── cari-puskesmas.blade.php     Cari puskesmas terdekat + rute Google Maps
└── partials/                    Grafik batang & donat, Mode Expo (HTML/CSS/JS, tanpa library)
public/css/siprokes.css          Gaya tampilan dashboard publik, termasuk warna tiap menu
docs/                            Panduan menjalankan (PDF), diagram, tangkapan layar
tests/                           109 pengujian otomatis, termasuk 70 skenario Black Box (php artisan test)
```

### Desain Database

```
puskesmas (id, nama, kecamatan, alamat, latitude, longitude, telepon, rawat_inap, layanan_24_jam)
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

Untuk memperbarui data, cukup upload spreadsheet Tableau yang baru lewat **Import Excel** (lihat
[Import Data dari Excel](#import-data-dari-excel)). Konversi ulang seluruh database dengan skrip Python hanya
diperlukan kalau ingin membangun ulang semua data dari awal:

```bash
pip install openpyxl
python tools/konversi_spreadsheet.py "C:\folder\spreadsheet"
php artisan migrate:fresh --seed
```

**Sebelum ditampilkan di expo:**
- Baca `tools/laporan_konversi.md` bagian B dan menu **Pemeriksaan Data** di admin, lalu konfirmasi temuannya ke pembimbing lapangan.
- Pastikan sudah ada izin dari Dinas Kesehatan untuk memakai data ini. Karena memuat data asli, **repo ini tetap private**.

Data rumah sakit (BOR, BTO, TOI, ALOS, GDR, NDR) belum dimasukkan, karena datanya per rumah sakit, bukan per puskesmas.

---

## Pengujian

```bash
php artisan test                    # semua pengujian (± 1–6 menit, tergantung kecepatan komputer)
php artisan test --filter=BlackBox  # 70 skenario Black Box saja
```

Pengujian yang tersedia:
- Dashboard tampil untuk semua menu dan tetap tampil walaupun data kosong.
- **Angka di database sama dengan dashboard Tableau Dinkes.** Contohnya lahir hidup 2025 = 17.531, BBLR Tlogosari Kulon = 48,
  IMD Bangetayu = 985, apotek = 420, kunjungan rawat jalan = 3.483.198.
- Total di dashboard sama dengan jumlah data per puskesmas.
- Import Excel (.xlsx): baris valid tersimpan, upload ulang memperbarui data, format angka Indonesia terbaca,
  baris salah (indikator salah ketik, nilai negatif, puskesmas kosong/tidak sesuai) ditolak, serta file CSV, .xls, dan file rusak ditolak.
- Konversi 50 spreadsheet asli Tableau sama persis dengan data awal, termasuk upload file bernama panjang.
- Kecepatan: dashboard tampil < 2 detik dan impor satu tahun (4.983 baris) < 30 detik.
- Profil puskesmas, pemeriksaan kualitas data (contoh: hepatitis ibu hamil 2025 naik dari 215 ke 19.075 terdeteksi), dan Mode Expo.

Sebelum `git push`, pastikan semua pengujian lulus.

---

## Catatan Teknis

- **Import Excel**: mesin import Filament hanya membaca CSV. `ImportExcelAction` membuka file .xlsx (arsip ZIP berisi XML)
  dengan `BacaXlsx` (ZipArchive + DOM), mengonversi spreadsheet Tableau dengan `KonversiTableau`, lalu menyerahkan tabel
  4 kolom di memori ke Filament, sehingga pencocokan kolom, validasi, dan notifikasinya tetap sama.
  Angka desimal dari sel Excel diteruskan dengan koma (12,5) agar tidak terbaca sebagai format ribuan.
- **Windows**: pemeriksaan jenis file (MIME) bawaan Filament dilepas, karena PHP di Windows sering salah mengenali file .xlsx.
  Penggantinya: ekstensi harus .xlsx dan isinya harus bisa dibuka. Nama file upload sementara juga dibuat pendek
  (`UnggahFileLivewire`), karena nama spreadsheet Tableau yang panjang membuat path melebihi batas ±260 karakter di Windows.
- **Antrean (queue)** diatur `QUEUE_CONNECTION=sync`, jadi import langsung diproses tanpa perlu
  menjalankan `php artisan queue:work`. Ini cukup untuk file berukuran ratusan sampai beberapa ribu baris.
- Job import/ekspor bawaan Filament melakukan login ulang yang mengganti sesi. Pada mode `sync`, hal ini
  bisa memunculkan error **419 Page Expired**. Masalah ini diatasi dengan `app/Jobs/TanpaGantiSesi.php`.
- Avatar admin memakai inisial buatan sendiri (`app/Filament/AvatarInisial.php`), jadi tidak bergantung pada internet.
- Logo SIPROKES (palang kesehatan + grafik batang naik) ada di `public/img/` dalam format SVG: `logo-siprokes.svg` (ikon),
  `logo-siprokes-admin.svg` dan `-gelap.svg` (logo + tulisan untuk panel admin). Ikon tab browser: `public/favicon.svg` dan `favicon.ico`.
- Font Plus Jakarta Sans diambil dari Google Fonts. Kalau offline, otomatis memakai font bawaan sistem.
- Warna menu diatur lewat atribut `data-tema` dan variabel CSS di `public/css/siprokes.css`
  (bagian *Tema warna per menu*). Untuk mengganti warna satu menu, cukup ubah baris menu itu.

---

## Tim & Cara Kerja Bersama

| Anggota | Menu yang dipegang |
| --- | --- |
| Jerico | Kesehatan Keluarga (Kesehatan Anak, Kesehatan Ibu, Usia Produktif & Lanjut), Sarana Kesehatan, Pembiayaan Kesehatan |
| Gherald | Gambaran Umum, Kesehatan Lingkungan |
| Benjamin | Pengendalian Penyakit, SDM Kesehatan |

Aturan kerja bersama:
1. Sebelum mulai: `git pull`.
2. Setelah selesai: `php artisan test` (harus lulus semua), lalu `git add .`, `git commit -m "pesan yang jelas"`, `git push`.
3. Catat keputusan dan perubahan penting di `CATATAN-TIM.txt`.

---

## Rencana Pengembangan

- **Peta interaktif 16 kecamatan** (sedang dikerjakan, belum digabung): kecamatan diwarnai menurut indikator pilihan,
  per 10.000 penduduk atau jumlah, tanpa perlu internet.
- Menambahkan data rumah sakit (BOR, ALOS, dan lainnya).
- Menambahkan target/capaian SPM per indikator dengan warna merah–kuning–hijau.
- Menambahkan aturan pemeriksaan data antarindikator (misalnya cakupan melebihi sasaran).
- Menambahkan ekspor dashboard ke PDF.
