# Laporan Konversi Data Profil Kesehatan Kota Semarang 2023–2025

Sumber: 67 spreadsheet (format Tableau) untuk sembilan menu:
- Bagian Jerico (49 file): Kesehatan Anak, Kesehatan Ibu, Usia Produktif & Lanjut, Sarana Kesehatan, Pembiayaan Kesehatan
- Bagian Gherald (5 file): Gambaran Umum, Kesehatan Lingkungan
- Bagian Benjamin (13 file): Pengendalian Penyakit, SDM Kesehatan

Hasil: **39 puskesmas**, **285 indikator**, **12.687 baris data** (2023: 2.635 · 2024: 5.069 · 2025: 4.983).

Skrip: `tools/konversi_spreadsheet.py` · Hasil: `database/data/*.csv` dan `contoh-csv/profil-kesehatan-<tahun>.csv`

---

## A. Perbaikan otomatis yang dilakukan

| Masalah di spreadsheet | Perbaikan |
| --- | --- |
| Penulisan nama puskesmas berbeda-beda: `Gunung pati`, `Karang ayu`, `Mangk+C63ang`, `Ngalian`, `Plamongansari` | Diseragamkan menjadi Gunungpati, Karangayu, Mangkang, Ngaliyan, Plamongan Sari |
| Penulisan kecamatan berbeda-beda: `Smg Utara`, `Semrang Timur`, `GajahMungkur`, `GunungPati`, dll. | Diseragamkan menjadi 16 nama kecamatan baku |
| **84 angka** (menu bagian Jerico) yang titik ribuannya terbaca sebagai desimal, misalnya usia lanjut Poncol 2025 tertulis `5.575` (terbaca 5,575) | Dikalikan 1.000 menjadi 5.575 orang. Daftar lengkap ada di `tools/perbaikan_titik_ribuan.txt` |
| Salah ketik kategori: `PNEUNOMIA`, `Tempat Praktik Mandiri Pesawat` | Pneumonia, Tempat Praktik Mandiri Perawat |
| Nama jenis komplikasi berubah antartahun: `Infeksi Lainnya` / `Infeksi`, `Jantung` / `Penyakit Jantung`, `Perdarahan ` (dengan spasi) | Digabung menjadi satu indikator agar bisa dibandingkan antartahun |
| Penyebab kematian neonatal "Kelainan Kongenital" (2024) berganti nama menjadi "Malformasi Kongenital, Deformasi, dan Kelainan Kromosom" (2025) | Digabung menjadi "Kelainan Kongenital/Malformasi" |
| 24 kategori bernilai 0 di semua tahun (misalnya Griya Sehat, Industri Farmasi, Kematian Ibu Bersalin) | Tidak dijadikan indikator |

Bukti perbaikan titik ribuan sudah benar: setelah diperbaiki, jumlah ibu hamil 2025 dari file "Jumlah Ibu Hamil"
menjadi **17.636**. Angka ini sama persis dengan kolom Jumlah Ibu Hamil di file Komplikasi Kebidanan. Total usia lanjut 2025
juga menjadi **190.557**, sama dengan file "total usia lanjut".

---

## B. Data yang perlu dikonfirmasi ke pembimbing

| No | Temuan | Yang dipakai di SIPROKES |
| --- | --- | --- |
| 1 | **Penyebab kematian ibu 2025 tidak masuk akal.** Isinya Keguguran 779, Penyebab Lainnya 731, Infeksi 43, Penyakit Jantung 13 kasus, padahal total kematian ibu 2025 hanya 14 (3 hamil + 11 nifas). Angka 731, 43, dan 13 sama persis dengan data *komplikasi kebidanan* 2025, jadi tampaknya salah salin. | Penyebab kematian ibu 2025 **tidak dimasukkan**. Data 2023–2024 tetap dipakai |
| 2 | **Jumlah ibu hamil 2025 ada tiga versi:** file Jumlah Ibu Hamil 17.636 (setelah perbaikan titik), file Komplikasi 17.636, dan kolom sasaran di file Imunisasi Td **24.417** | 17.636 |
| 3 | **Lahir mati 2025:** file Kelahiran 131, file Proporsi Status Kelahiran **91** | 131 (sama dengan dashboard Tableau dan data kematian bayi 72 + 59) |
| 4 | **Jumlah bayi lahir 2025 per puskesmas** (file "Jumlah Bayi Lahir") totalnya **22.443**, sedangkan lahir hidup 2025 = 17.531. Untuk 2024, kedua file sama (17.401). Contoh: Kedungmundu 1.950 di file ini, tetapi 1.326 lahir hidup di file Kelahiran | Lahir hidup dari file Kelahiran (17.531). File "Jumlah Bayi Lahir" tidak dipakai |
| 5 | File "Jumlah lahir hidup di puskesmas" (menu Ibu) memberi angka lain lagi: 2024 = 14.620, 2025 = 17.622 | Tidak dipakai (lihat no. 4) |
| 6 | **Sarana 2025 banyak yang 0:** Praktik Mandiri Dokter, Dokter Gigi, Dokter Spesialis, Bidan, Perawat, Panti Sehat, dan Laboratorium. Pada 2024, jumlahnya 437, 152, 14, 122, 13, 713, dan 27. Akibatnya total fasilitas turun dari 2.769 (2024) ke 1.315 (2025) | Dipakai apa adanya, tetapi kemungkinan besar data 2025 belum diisi |
| 7 | **Kunjungan RS Unimus 2024 tertulis `873.827`** (desimal), padahal tahun 2025 hanya 16.880. Bisa berarti 874 atau 873.827 kunjungan | Dibiarkan sesuai file (≈874). Perlu konfirmasi |
| 8 | **Imunisasi Td1 ibu hamil 2025 = 0** di semua puskesmas, sedangkan Td5 naik tajam (10.488 → 18.032) | Dipakai apa adanya |
| 9 | **Skrining usia produktif 2025 melebihi jumlah penduduk** (1.211.955 diskrining dari 1.075.035 penduduk). Pada 2024, keduanya sama persis (100%). Total penduduk usia produktif 2025 per puskesmas = 1.075.035, sedangkan file "total usia produktif" = 1.116.696 | Dipakai apa adanya |
| 10 | **Anggaran 2023** memakai kategori *Belanja Operasi* (Rp748,1 miliar), sedangkan 2024–2025 dirinci menjadi Belanja Pegawai dan Belanja Barang & Jasa. Tabel dashboard Tableau tidak punya kolom Belanja Operasi, sehingga total "All" APBD Kab/Kota di Tableau (Rp2.236,9 M) kemungkinan **belum memasukkan Rp748,1 M** tersebut | Semua jenis belanja dijumlahkan: APBD Kab/Kota 2023–2025 = Rp2.985,0 M |
| 11 | Anggaran APBD Provinsi 2025 tidak ada datanya. APBN 2023 = 0 | Dipakai apa adanya |
| 12 | Puskesmas Bulusan dan Plamongan Sari belum ada di data 2023 | Wajar (puskesmas baru), tampil "–" untuk 2023 |
| 13 | **Imunisasi Campak Rubela** hanya ada di 2024 (25.560), sedangkan 2025 hanya ada **Campak Rubela 2** (21.421). Belum jelas apakah ini kategori yang sama dengan nama baru, atau 2025 memang hanya mencatat dosis kedua | Dibiarkan sebagai dua indikator terpisah |
| 14 | **Ibu hamil K4 tahun 2025 = 0** di semua puskesmas, padahal K1 = 17.636 dan K6 = 17.547 | Dipakai apa adanya, kemungkinan belum diisi |
| 15 | **Kunjungan neonatal KN1 dan KN Lengkap 2025** sama persis dengan jumlah lahir hidup (17.531) di semua puskesmas, artinya cakupan 100% | Dipakai apa adanya (sama dengan dashboard Tableau) |

---

## C. Menu Gambaran Umum dan Kesehatan Lingkungan (bagian Gherald)

| No | Temuan | Penanganan di SIPROKES |
| --- | --- | --- |
| 16 | **32 angka penduduk menurut kelompok umur 2025** titik ribuannya terbaca sebagai desimal, misalnya laki-laki 0–4 tahun tertulis `48.814` | Dikalikan 1.000. Setelah diperbaiki, jumlah penduduk menurut umur 2025 = **1.702.768**, sama persis dengan jumlah penduduk 16 kecamatan (2024 juga sama: 1.702.379) |
| 17 | **Jumlah penduduk per kecamatan 2024 sama persis dengan 2023** di ke-16 kecamatan | Dipakai apa adanya, kemungkinan data 2024 disalin dari 2023 |
| 18 | Jumlah rumah tangga dan rata-rata jiwa per rumah tangga 2023–2024 tertulis **0** | Tidak dimasukkan (dianggap belum ada data); hanya 2025 yang dipakai |
| 19 | Luas wilayah sedikit berbeda antartahun (373,51 / 373,78 / 373,6 km²) karena pembulatan per kecamatan | Dipakai apa adanya. Kepadatan penduduk dihitung ulang dari jumlah penduduk ÷ luas |
| 20 | Pendidikan "Tidak Memiliki Ijazah SD" dan "Sekolah Menengah Kejuruan" bernilai 0 di semua tahun | Tidak dijadikan indikator |
| 21 | **File Akses Sanitasi dan STBM tidak punya kolom Tahun.** Isinya dua blok berurutan | Blok pertama dianggap **2024**, blok kedua **2025** (baris pertama blok kedua bertanda 2025, dan total KK Stop BABS blok kedua = baris total 571.931). Perlu konfirmasi |
| 22 | Pada file STBM, judul kolom PUSKESMAS dan KECAMATAN **tertukar** | Dibaca sesuai isinya |
| 23 | **KK CTPS 2024 sama persis dengan KK Stop BABS 2024** di semua puskesmas (546.871) | Dipakai apa adanya, kemungkinan salin |
| 24 | "Desa 5 Pilar STBM" berjumlah 177, sama dengan jumlah kelurahan di Kota Semarang, pada 2024 dan 2025 | Dicatat sebagai "Kelurahan 5 Pilar STBM" |

## D. Menu Pengendalian Penyakit dan SDM Kesehatan (bagian Benjamin)

| No | Temuan | Penanganan di SIPROKES |
| --- | --- | --- |
| 25 | File ringkasan "Book1" (TBC 4.965) dan "total kasus hiv" (691 dan 612) sama dengan jumlah dari file rinciannya. File HIV tanpa kolom Tahun sama dengan data HIV 2024 | Tidak dimuat terpisah; angkanya sudah tercakup dari file rincian |
| 26 | 4 baris pneumonia berat 2025 (Purwoyoso, Ngaliyan, Mangkang, Karanganyar) **tertulis dua kali**, nilainya 0 | Hanya baris pertama yang dipakai |
| 27 | Salah ketik kategori "Pneunomia" | Pneumonia |
| 28 | **Diare 2025: jumlah yang mendapat oralit sama persis dengan yang dilayani** (43.099 dan 9.199), sedangkan 2024 hanya 70% (28.849 dari 41.038) | Dipakai apa adanya |
| 29 | **Penderita kusta selesai berobat (RFT) 2025 = 0** di semua puskesmas | Dipakai apa adanya, kemungkinan belum diisi |
| 30 | **Ibu hamil diperiksa hepatitis: 2024 = 215, 2025 = 19.075** | Dipakai apa adanya, perlu konfirmasi (kemungkinan 2024 hanya mencatat sebagian) |
| 31 | SDM 2025 memuat unit "Puskesmas Kalgawe" (23 tenaga) yang tidak ada di daftar 39 puskesmas | **Tidak dimasukkan**, perlu konfirmasi |
| 32 | Nama unit dan kategori tenaga tidak seragam: `Ngemplak S`, `Plamongan sari`, `DR SPESIALIS`, `TENAGA KESEHATAN LLINGKUNGAN`, `TENAGA PSIKOLOGIS KLINIS`, spasi berlebih | Diseragamkan |
| 33 | Kategori tenaga berubah pada 2025: **Apoteker** dan **Ahli Teknologi Laboratorium Medik** tidak ada lagi; sebaliknya Tenaga Teknis Kefarmasian dan Teknik Biomedika naik. Teknik Biomedika di puskesmas 2024 = 0 | Dipakai apa adanya; perbandingan antartahun untuk kategori ini perlu hati-hati |
| 34 | **Dokter spesialis di rumah sakit: 2023 = 0, 2024 = 1.953, 2025 = 493**, sedangkan dokter umum di RS 2023 = 1.488 | Dipakai apa adanya, kemungkinan cara pengelompokan berbeda antartahun |
| 35 | Data SDM rumah sakit tercatat per rumah sakit (32–38 RS) | Dijumlahkan menjadi data tingkat kota "Tenaga Kesehatan di Rumah Sakit" |

---

Data rumah sakit (BOR, BTO, TOI, ALOS, GDR, NDR) **belum dimasukkan**, karena datanya per rumah sakit, bukan per puskesmas.
Data ini bisa ditambahkan kalau diperlukan.
