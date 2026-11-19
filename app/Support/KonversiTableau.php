<?php

namespace App\Support;

/**
 * Mengubah spreadsheet asli Profil Kesehatan (sumber data dashboard Tableau Dinkes) menjadi baris
 * SIPROKES: indikator, puskesmas, tahun, nilai.
 *
 * Aturannya sama dengan tools/konversi_spreadsheet.py yang dipakai untuk mengisi database pertama kali,
 * termasuk perbaikan data yang ditemukan saat PKL (nama puskesmas salah tulis, titik ribuan yang terbaca
 * sebagai desimal, kolom yang tertukar, dan sebagainya). Setiap file dikenali dari namanya, karena banyak
 * file yang judul kolomnya sama persis (misalnya sembilan file Usia Produktif hanya berisi Puskesmas/Total/Tahun).
 *
 * Satu file diproses sendiri-sendiri: nilai dengan indikator, puskesmas, dan tahun yang sama dijumlahkan
 * (misalnya Lahir Hidup laki-laki + perempuan).
 */
class KonversiTableau
{
    // ------------------------------------------------------------ normalisasi (sama dengan skrip Python)
    public const NAMA_PUSKESMAS = [
        'Gunung pati' => 'Gunungpati', 'Karang ayu' => 'Karangayu', 'Mangk+C63ang' => 'Mangkang',
        'Ngalian' => 'Ngaliyan', 'Plamongansari' => 'Plamongan Sari',
    ];

    public const NAMA_KECAMATAN = [
        'Smg Utara' => 'Semarang Utara', 'Smg Timur' => 'Semarang Timur', 'Semrang Timur' => 'Semarang Timur',
        'Smg Barat' => 'Semarang Barat', 'Smg Selatan' => 'Semarang Selatan', 'Semrang Selatan' => 'Semarang Selatan',
        'Smg Tengah' => 'Semarang Tengah', 'GajahMungkur' => 'Gajahmungkur', 'GunungPati' => 'Gunungpati',
    ];

    private const KECIL = ['dan', 'di', 'pada', 'atau', 'dengan', 'menurut', 'yang'];

    private const SINGKATAN = ['BBLR', 'IMD', 'KN1', 'KN', 'DPT-HB-HIB3', 'KIA', 'SDIDTK', 'MTBS', 'BB/U', 'TB/U', 'BB/TB', 'SD', 'SD/MI',
        'SMP/MTS', 'SMA/MA', 'PD3I', 'COVID-19', 'K1', 'K4', 'K6', 'KF1', 'KF', 'TTD', 'KEK', 'AKDR', 'MOP', 'MOW',
        'MAL', 'PBI', 'APBN', 'APBD', 'PPU', 'PBPU', 'BP', 'PTM', 'DAK', 'DAU', 'DIF', 'KUA'];

    private const JK = ['LAKI-LAKI' => 'Laki-Laki', 'PEREMPUAN' => 'Perempuan', 'Laki-Laki' => 'Laki-Laki', 'Perempuan' => 'Perempuan'];

    /** File Kesehatan Lingkungan tidak punya kolom Tahun: blok pertama = tahun ini, blok berikutnya +1. */
    public const TAHUN_AWAL_LINGKUNGAN = 2024;

    /**
     * Daftar file yang dikenali: potongan nama file => [nama resep, keterangan].
     * Urutan penting: potongan yang lebih khusus ditulis lebih dulu.
     */
    public const FILE = [
        // ---- Kesehatan Anak
        'jumlah kelahiran bayi' => ['kelahiran', 'Kesehatan Anak · Kelahiran bayi'],
        'kematian bayi)' => ['kematianBayi', 'Kesehatan Anak · Kematian bayi'],
        'penyebab kematian neonatal' => ['penyebabNeonatal', 'Kesehatan Anak · Penyebab kematian neonatal'],
        'penyebab kematian post neonatal' => ['penyebabPostNeonatal', 'Kesehatan Anak · Penyebab kematian post neonatal'],
        'penyebab kematian anak balita' => ['penyebabBalita', 'Kesehatan Anak · Penyebab kematian anak balita'],
        'bblr) dan prematur' => ['bblr', 'Kesehatan Anak · BBLR dan prematur'],
        'mendapat imd' => ['imd', 'Kesehatan Anak · IMD'],
        'kur6 bulan dapat asi' => ['asi', 'Kesehatan Anak · ASI eksklusif'],
        'kunjungan neonatal' => ['kunjunganNeonatal', 'Kesehatan Anak · Kunjungan neonatal'],
        'cakupan imunisasi dpt' => ['imunisasiBayi', 'Kesehatan Anak · Imunisasi bayi'],
        'pelayanan kesehatan balita' => ['pelayananBalita', 'Kesehatan Anak · Pelayanan kesehatan balita'],
        'vitamin a' => ['vitaminA', 'Kesehatan Anak · Vitamin A'],
        'status gizi balita' => ['giziBalita', 'Kesehatan Anak · Status gizi balita'],
        'usia pendidikan' => ['usiaPendidikan', 'Kesehatan Anak · Pelayanan kesehatan usia pendidikan'],
        // ---- Kesehatan Ibu
        'komplikasi kebidanan' => ['komplikasi', 'Kesehatan Ibu · Komplikasi kebidanan dan jumlah ibu hamil'],
        'kb pasca persalinan' => ['kbPasca', 'Kesehatan Ibu · KB pasca persalinan dan jumlah ibu bersalin'],
        'pada ibu hamil, ibu bersalin' => ['pelayananIbu', 'Kesehatan Ibu · Pelayanan ibu hamil, bersalin, nifas'],
        'imunisasi td' => ['imunisasiTd', 'Kesehatan Ibu · Imunisasi Td ibu hamil'],
        'tablet tambah darah' => ['ttd', 'Kesehatan Ibu · Tablet tambah darah'],
        'kematian ibu menurut kecamatan' => ['kematianIbu', 'Kesehatan Ibu · Kematian ibu per puskesmas'],
        'kematian ibu menurut penyebab' => ['penyebabKematianIbu', 'Kesehatan Ibu · Penyebab kematian ibu'],
        'peserta kb aktif' => ['kbAktif', 'Kesehatan Ibu · KB aktif'],
        // ---- Usia Produktif & Lanjut
        'jumlah penduduk usia produktif' => ['usiaProduktif', 'Usia Produktif · Penduduk usia produktif'],
        'yang mendapat pelayanan skrining' => ['skriningProduktif', 'Usia Produktif · Skrining kesehatan'],
        'usia 15-59 tahun yang beresiko' => ['berisiko', 'Usia Produktif · Usia produktif berisiko'],
        'jumlah usia lanjut (60tahun+) menurut' => ['usiaLanjut', 'Usia Lanjut · Penduduk usia lanjut'],
        'jumlah usia lanjut (60tahun+) yang mendapat' => ['skriningLansia', 'Usia Lanjut · Skrining kesehatan'],
        'catin terdaftar' => ['catinTerdaftar', 'Calon Pengantin · Terdaftar di KUA'],
        'catin mendapat layanan' => ['catinLayanan', 'Calon Pengantin · Mendapat layanan kesehatan'],
        'catin perempuan anemia' => ['catinAnemia', 'Calon Pengantin · Perempuan anemia'],
        'catin perempuan kurang gizi' => ['catinGizi', 'Calon Pengantin · Perempuan kurang gizi'],
        // ---- Sarana Kesehatan
        'sarana-kesehatan' => ['sarana', 'Sarana Kesehatan · Jumlah fasilitas kesehatan'],
        'kunjungan)' => ['kunjungan', 'Sarana Kesehatan · Kunjungan rawat jalan dan rawat inap'],
        'posyandu posbindu' => ['posyandu', 'Sarana Kesehatan · Posyandu dan Posbindu'],
        // ---- Pembiayaan
        'p2 (1)' => ['anggaran', 'Pembiayaan · Alokasi anggaran'],
        'p2)' => ['jkn', 'Pembiayaan · Kepesertaan JKN'],
        // ---- Gambaran Umum
        'gambaran umum 1' => ['wilayah', 'Gambaran Umum · Wilayah dan penduduk per kecamatan'],
        'gambaran umum 2' => ['kelompokUmur', 'Gambaran Umum · Penduduk menurut kelompok umur'],
        'gambaran umum 3' => ['pendidikan', 'Gambaran Umum · Pendidikan tertinggi'],
        // ---- Kesehatan Lingkungan
        'akses sanitasi' => ['aksesSanitasi', 'Kesehatan Lingkungan · KK dengan akses sanitasi'],
        'sanitasi total berbasis masyarakat' => ['stbm', 'Kesehatan Lingkungan · STBM'],
        // ---- Pengendalian Penyakit
        'semua kasus tuberkulosis' => ['tbc', 'Pengendalian Penyakit · Kasus TBC'],
        'keberhasilan kasus tbc' => ['tbcBerhasil', 'Pengendalian Penyakit · Keberhasilan pengobatan TBC'],
        'penemuan pneunomia' => ['pneumonia', 'Pengendalian Penyakit · Pneumonia'],
        'kasus diare' => ['diare', 'Pengendalian Penyakit · Diare'],
        'kasus baru kusta' => ['kustaBaru', 'Pengendalian Penyakit · Kasus baru kusta'],
        'kusta pb & mb' => ['kustaRft', 'Pengendalian Penyakit · Kusta selesai berobat'],
        'hiv menurut jenis kelamin.xlsx' => ['hiv', 'Pengendalian Penyakit · HIV menurut kelompok umur'],
        'diperiksa hepatitis' => ['hepatitis', 'Pengendalian Penyakit · Pemeriksaan hepatitis ibu hamil'],
        // ---- SDM Kesehatan
        'file_excel_preprocessed (1)' => ['sdm', 'SDM Kesehatan · Tenaga kesehatan'],
    ];

    /** File Tableau yang dikenali tetapi tidak dipakai, beserta alasannya. */
    public const TIDAK_DIPAKAI = [
        'total lahir hidup' => 'isinya total kota, yang dihitung SIPROKES dari file "Jumlah Kelahiran Bayi"',
        'jumlah bayi lahir berdasarkan' => 'data kelahiran diambil dari file "Jumlah Kelahiran Bayi"',
        'jumlah ibu hamil) (2)' => 'jumlah ibu hamil diambil dari file "Komplikasi Kebidanan"',
        'jumlah lahir hidup di puskesmas' => 'data kelahiran diambil dari file "Jumlah Kelahiran Bayi"',
        'proporsi' => 'isinya total kota, yang dihitung SIPROKES dari file per puskesmas',
        'book1' => 'isinya hanya satu angka total TBC',
        'total kasus hiv' => 'isinya total kota, yang dihitung SIPROKES dari file "hiv menurut jenis kelamin"',
        'jumlah kasus hiv menurut jenis kelamin dan kelompok umur' => 'tidak punya kolom Tahun; gunakan file "hiv menurut jenis kelamin"',
        'total usia' => 'isinya total kota, yang dihitung SIPROKES dari file per puskesmas',
        'bor bto toi alos' => 'data rumah sakit (BOR, BTO, TOI, ALOS) belum dimuat di SIPROKES',
        'gdr ndr' => 'data rumah sakit (GDR, NDR) belum dimuat di SIPROKES',
        'file_excel_preprocessed (2)' => 'data SDM diambil dari file "file_excel_preprocessed (1)"',
    ];

    /** @var array<string, float|int> "indikator|puskesmas|tahun" => nilai */
    private array $nilai = [];

    /** @var string[] catatan untuk admin (perbaikan otomatis, baris yang dilewati) */
    public array $catatan = [];

    /** @param string[] $puskesmasTerdaftar nama puskesmas di database (dipakai untuk file SDM) */
    private function __construct(private array $puskesmasTerdaftar = []) {}

    /** @return array{0: string, 1: string}|null [resep, keterangan] kalau nama file dikenali */
    public static function kenali(string $namaFile): ?array
    {
        $nama = mb_strtolower($namaFile);
        foreach (self::FILE as $potongan => $resep) {
            if (str_contains($nama, $potongan)) {
                return $resep;
            }
        }

        return null;
    }

    public static function alasanTidakDipakai(string $namaFile): ?string
    {
        $nama = mb_strtolower($namaFile);
        foreach (self::TIDAK_DIPAKAI as $potongan => $alasan) {
            if (str_contains($nama, $potongan)) {
                return $alasan;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris  isi sheet pertama (baris pertama = judul kolom)
     * @param  string[]  $puskesmasTerdaftar
     * @return array{baris: array<int, array{0: string, 1: string, 2: int, 3: float|int}>, catatan: string[]}
     *
     * @throws \RuntimeException kalau file tidak dikenali atau kolom yang dibutuhkan tidak ada
     */
    public static function konversi(string $namaFile, array $baris, array $puskesmasTerdaftar = []): array
    {
        $resep = self::kenali($namaFile);
        if (! $resep) {
            throw new \RuntimeException(($alasan = self::alasanTidakDipakai($namaFile))
                ? "file \"{$namaFile}\" tidak dipakai SIPROKES karena {$alasan}."
                : "file \"{$namaFile}\" tidak dikenali. Gunakan template 4 kolom (indikator, puskesmas, tahun, nilai) "
                    . 'atau spreadsheet Tableau Dinkes dengan nama file aslinya.');
        }

        $k = new self($puskesmasTerdaftar);
        $k->{$resep[0]}(self::keBaris($baris));

        $hasil = [];
        foreach ($k->nilai as $kunci => $v) {
            [$indikator, $puskesmas, $tahun] = explode('|', $kunci);
            $hasil[] = [$indikator, $puskesmas, (int) $tahun, $v];
        }

        return ['baris' => $hasil, 'catatan' => $k->catatan];
    }

    /** Baris sheet → daftar baris berkunci judul kolom (judul dirapikan, baris kosong dilewati). */
    private static function keBaris(array $isi): array
    {
        $isi = array_values(array_filter($isi, fn ($r) => collect($r)->contains(fn ($v) => $v !== null && $v !== '')));
        if (! $isi) {
            throw new \RuntimeException('sheet pertama kosong.');
        }
        $kepala = array_map(fn ($h) => $h === null ? '' : trim((string) $h), array_shift($isi));

        return array_map(function ($r) use ($kepala) {
            $baris = [];
            foreach ($kepala as $i => $h) {
                $baris[$h] = $r[$i] ?? null;
            }

            return $baris;
        }, $isi);
    }

    // ------------------------------------------------------------ fungsi bantu (padanan skrip Python)

    /** 'BALITA DILAYANI MTBS' → 'Balita Dilayani MTBS'. Teks yang sudah huruf campuran dibiarkan. */
    public static function judul(mixed $teks): string
    {
        $teks = trim(preg_replace('/\s+/u', ' ', (string) $teks));
        if ($teks !== mb_strtoupper($teks)) {
            return $teks;
        }
        $kata = [];
        foreach (explode(' ', $teks) as $i => $k) {
            $inti = mb_strtoupper(preg_replace('/[^A-Za-z0-9\/+-]/', '', $k));
            if (in_array($inti, self::SINGKATAN, true) || (str_starts_with($k, '(') && mb_strlen($inti) <= 6)) {
                $kata[] = str_replace(['HIB', 'MTS'], ['Hib', 'MTs'], mb_strtoupper($k));
            } elseif ($i > 0 && in_array(mb_strtolower($k), self::KECIL, true)) {
                $kata[] = mb_strtolower($k);
            } else {
                $kata[] = mb_strtoupper(mb_substr($k, 0, 1)) . mb_strtolower(mb_substr($k, 1));
            }
        }

        return implode(' ', $kata);
    }

    private static function rapi(mixed $teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $teks));
    }

    /** Tahun bisa tertulis 2024 atau sebagai tanggal Excel (44927 = 1 Januari 2023). */
    public static function tahun(mixed $v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (! is_numeric($v)) {
            return null;
        }
        $v = (float) $v;
        if ($v > 3000) {
            return (int) (new \DateTimeImmutable('1899-12-30'))->modify('+' . (int) $v . ' days')->format('Y');
        }

        return (int) $v;
    }

    /** Perbaiki angka yang titik ribuannya terbaca sebagai desimal: 5.575 → 5575. */
    private function angka(mixed $v, string $konteks): int|float|null
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_string($v)) {
            $v = str_replace(['.', ','], ['', '.'], trim($v));
            if (! is_numeric($v)) {
                return null;
            }
            $v = (float) $v;
        }
        if (is_float($v) && fmod($v, 1.0) != 0.0) {
            $kali = $v * 1000;
            if (abs($kali - round($kali)) < 1e-6) {
                $this->catatan[] = "Titik ribuan diperbaiki: {$konteks}: {$v} → " . (int) round($kali);

                return (int) round($kali);
            }

            return $v;
        }

        return is_float($v) && $v == floor($v) && abs($v) < 1e15 ? (int) $v : $v;
    }

    private static function pusk(mixed $nama): string
    {
        $nama = self::rapi($nama);

        return self::NAMA_PUSKESMAS[$nama] ?? $nama;
    }

    private static function kec(mixed $nama): string
    {
        $nama = self::rapi($nama);

        return self::NAMA_KECAMATAN[$nama] ?? $nama;
    }

    private static function wajib(array $baris, array $kolom): void
    {
        $ada = array_keys($baris[0] ?? []);
        foreach ($kolom as $k) {
            if (! in_array($k, $ada, true)) {
                throw new \RuntimeException("kolom \"{$k}\" tidak ditemukan di file. Kolom yang ada: " . implode(', ', array_filter($ada)) . '.');
            }
        }
    }

    private function tambah(string $nama, ?string $puskesmas, ?int $tahun, mixed $v, string $konteks = '', bool $desimalAsli = false): void
    {
        $v = $desimalAsli ? ($v === null || $v === '' ? null : round((float) $v, 2)) : $this->angka($v, $konteks);
        if ($v === null || $tahun === null) {
            return;
        }
        $kunci = $nama . '|' . ($puskesmas ?? '') . '|' . $tahun;
        $this->nilai[$kunci] = ($this->nilai[$kunci] ?? 0) + $v;
    }

    /** File per puskesmas (bisa ada kolom kategori) → indikator per puskesmas. */
    private function perPuskesmas(array $baris, string $kolomNilai = 'Total', ?string $kategori = null, ?string $namaTetap = null,
        array $ganti = [], ?string $kolomPusk = null, ?\Closure $saring = null): void
    {
        $kp = $kolomPusk ?? (array_key_exists('Puskesmas', $baris[0] ?? []) ? 'Puskesmas' : 'Nama Puskesmas');
        self::wajib($baris, array_filter([$kp, $kolomNilai, $kategori]));
        foreach ($baris as $r) {
            if (($saring && ! $saring($r)) || ! $r[$kp]) {
                continue;
            }
            $p = self::pusk($r[$kp]);
            $asli = $kategori ? self::rapi($r[$kategori]) : '';
            $nama = $namaTetap ?? $ganti[$asli] ?? $ganti[self::judul($asli)] ?? self::judul($asli);
            $th = self::tahun($r['Tahun'] ?? null);
            $this->tambah($nama, $p, $th, $r[$kolomNilai], "{$p} / {$th}", str_starts_with($kolomNilai, 'Perkiraan'));
        }
    }

    private function tingkatKota(array $baris, string $kategori, string $kolomNilai = 'Total', string $awalan = '', array $ganti = [], ?\Closure $saring = null): void
    {
        self::wajib($baris, [$kategori, $kolomNilai]);
        foreach ($baris as $r) {
            if (($saring && ! $saring($r)) || trim((string) $r[$kategori]) === '') {
                continue;
            }
            $nama = $awalan . self::judul($r[$kategori]);
            $nama = $ganti[$nama] ?? $nama;
            $th = self::tahun($r['Tahun'] ?? null);
            $this->tambah($nama, null, $th, $r[$kolomNilai], "{$nama} / {$th}");
        }
    }

    private static function gantiJk(string $awalan): array
    {
        return array_map(fn ($v) => $awalan . $v, self::JK);
    }

    // ================================================================ KESEHATAN ANAK
    private function kelahiran(array $b): void
    {
        $this->perPuskesmas($b, kolomPusk: 'Nama Puskesmas', kategori: 'Status Kelahiran', ganti: ['Hidup' => 'Lahir Hidup', 'Mati' => 'Lahir Mati']);
    }

    private function kematianBayi(array $b): void
    {
        $this->tingkatKota($b, 'Jenis Kelamin', awalan: 'Kematian Bayi ');
    }

    private function penyebabNeonatal(array $b): void
    {
        $this->tingkatKota($b, 'Penyebab', awalan: 'Neonatal: ', ganti: [
            'Neonatal: Kelainan Cardiovaskular dan Respiratori' => 'Neonatal: Kelainan Kardiovaskular dan Respiratori',
            // "Kelainan Kongenital" (2024) berganti nama di 2025 → digabung supaya bisa dibandingkan
            'Neonatal: Kelainan Kongenital' => 'Neonatal: Kelainan Kongenital/Malformasi',
            'Neonatal: Malformasi Kongenital, Deformasi, dan Kelainan Kromosom' => 'Neonatal: Kelainan Kongenital/Malformasi',
        ]);
    }

    private function penyebabPostNeonatal(array $b): void
    {
        $this->tingkatKota($b, 'Penyebab', awalan: 'Post Neonatal: ', ganti: ['Post Neonatal: Pneunomia' => 'Post Neonatal: Pneumonia']);
    }

    private function penyebabBalita(array $b): void
    {
        $this->tingkatKota($b, 'Penyebab', awalan: 'Anak Balita: ');
    }

    private function bblr(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenis Bayi', ganti: ['BBLR' => 'Bayi Berat Badan Lahir Rendah (BBLR)', 'Prematur' => 'Bayi Prematur']);
    }

    private function imd(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Bayi Baru Lahir Mendapat IMD');
    }

    private function asi(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Bayi <6 Bulan Mendapat ASI Eksklusif');
    }

    private function kunjunganNeonatal(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenis Kunjungan', ganti: ['KN1' => 'Kunjungan Neonatal Pertama (KN1)', 'KN Lengkap' => 'Kunjungan Neonatal Lengkap']);
    }

    private function imunisasiBayi(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenis Imunisasi', ganti: [
            'DPT-HB-Hib3' => 'Imunisasi DPT-HB-Hib3', 'Polio 4*' => 'Imunisasi Polio 4', 'Campak Rubela' => 'Imunisasi Campak Rubela',
            'Campak Rubela 2' => 'Imunisasi Campak Rubela 2', 'Imunisasi Dasar Lengkap' => 'Imunisasi Dasar Lengkap',
        ]);
    }

    private function pelayananBalita(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Cakupan Pelayanan');
    }

    private function vitaminA(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Kategori Bayi', ganti: [
            'Bayi 6-11 Bulan' => 'Vitamin A Bayi 6–11 Bulan', 'Anak Balita (12-59 Bulan)' => 'Vitamin A Anak Balita 12–59 Bulan',
            'Balita (6-59 Bulan)' => 'Vitamin A Balita 6–59 Bulan',
        ]);
    }

    private function giziBalita(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Status Gizi Balita', ganti: [
            'BALITA BERAT BADAN KURANG (BB/U)' => 'Balita Berat Badan Kurang (BB/U)', 'BALITA PENDEK (TB/U)' => 'Balita Pendek (TB/U)',
            'BALITA GIZI KURANG (BB/TB : < -2 s.d -3 SD)' => 'Balita Gizi Kurang (BB/TB)', 'BALITA GIZI BURUK (BB/TB: < -3 SD)' => 'Balita Gizi Buruk (BB/TB)',
        ]);
    }

    private function usiaPendidikan(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenjang Sekolah', ganti: [
            'SD/MI' => 'Pelayanan Kesehatan SD/MI', 'SMP/MTs' => 'Pelayanan Kesehatan SMP/MTs', 'SMA/MA' => 'Pelayanan Kesehatan SMA/MA',
        ]);
    }

    // ================================================================ KESEHATAN IBU
    private function komplikasi(array $b): void
    {
        // Satu file ini dipakai untuk empat hal; jumlah ibu hamil diambil dari baris "Anemia" (satu baris per puskesmas)
        $anemia = fn ($r) => $r['Jenis Komplikasi'] === 'Anemia';
        $this->perPuskesmas($b, kolomNilai: 'Jumlah Ibu Hamil', namaTetap: 'Jumlah Ibu Hamil', saring: $anemia);
        $this->perPuskesmas($b, kolomNilai: 'Perkiraan Bumil dengan Komplikasi', namaTetap: 'Perkiraan Ibu Hamil dengan Komplikasi', saring: $anemia);
        $this->perPuskesmas($b, kolomNilai: 'Bumil dengan Komplikasi yang Ditangani', namaTetap: 'Ibu Hamil dengan Komplikasi Ditangani', saring: $anemia);
        $this->perPuskesmas($b, kategori: 'Jenis Komplikasi', ganti: [
            'Infeksi Lainnya' => 'Komplikasi Infeksi', 'Infeksi' => 'Komplikasi Infeksi', 'Jantung' => 'Komplikasi Penyakit Jantung',
            'Penyakit Jantung' => 'Komplikasi Penyakit Jantung', 'Kurang Energi Kronis (KEK)' => 'Komplikasi KEK',
            'Anemia' => 'Komplikasi Anemia', 'Perdarahan' => 'Komplikasi Perdarahan', 'Tuberkulosis' => 'Komplikasi Tuberkulosis',
            'Malaria' => 'Komplikasi Malaria', 'Preklampsia/ Eklamsia' => 'Komplikasi Preeklamsia/Eklamsia',
            'Diabetes Melitus' => 'Komplikasi Diabetes Melitus', 'Covid-19' => 'Komplikasi COVID-19', 'PREKLAMPSIA/ EKLAMSIA' => 'Komplikasi Preeklamsia/Eklamsia',
            'Penyebab Lainnya' => 'Komplikasi Penyebab Lainnya',
        ]);
    }

    private function kbPasca(array $b): void
    {
        $this->perPuskesmas($b, kolomNilai: 'Jumlah Ibu Bersalin', namaTetap: 'Jumlah Ibu Bersalin', saring: fn ($r) => $r['Jenis KB'] === 'Kondom');
        $this->perPuskesmas($b, kategori: 'Jenis KB', ganti: self::awalanKb('KB Pasca Persalinan '));
    }

    private static function awalanKb(string $awalan): array
    {
        $hasil = [];
        foreach (['Kondom', 'Suntik', 'Pil', 'AKDR', 'MOP', 'MOW', 'Implan', 'MAL'] as $k) {
            $hasil[$k] = $awalan . $k;
        }

        return $hasil;
    }

    private function pelayananIbu(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Kunjungan', ganti: [
            'K1' => 'Ibu Hamil K1', 'K4' => 'Ibu Hamil K4', 'K6' => 'Ibu Hamil K6', 'Persalinan di Fasyankes' => 'Persalinan di Fasyankes',
            'KF1' => 'Ibu Nifas KF1', 'KF Lengkap' => 'Ibu Nifas KF Lengkap', 'Ibu Nifas Mendapat Vit A' => 'Ibu Nifas Mendapat Vitamin A',
        ]);
    }

    private function imunisasiTd(array $b): void
    {
        $ganti = [];
        foreach (['Td1', 'Td2', 'Td3', 'Td4', 'Td5', 'Td2+'] as $k) {
            $ganti[$k] = "Imunisasi {$k}";
        }
        $this->perPuskesmas($b, kategori: 'Jenis Imunisasi', ganti: $ganti);
    }

    private function ttd(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Ibu Hamil yang Mendapatkan dan Menkonsumsi', ganti: [
            'Ibu Hamil yang Mendapatkan' => 'Ibu Hamil Mendapat TTD', 'Ibu Hamil yang Mengkonsumsi' => 'Ibu Hamil Mengonsumsi TTD',
        ]);
    }

    private function kematianIbu(array $b): void
    {
        $this->perPuskesmas($b, kolomPusk: 'Nama Puskesmas', kategori: 'Jenis Kematian');
    }

    private function penyebabKematianIbu(array $b): void
    {
        // Data penyebab kematian ibu 2025 isinya sama dengan data komplikasi kebidanan (temuan saat PKL), jadi tidak dipakai
        $this->tingkatKota($b, 'Jenis Penyebab Kematian IBU', awalan: 'Penyebab: ',
            ganti: ['Penyebab: KELAINAN JANTUNG dan PEMBULUH DARAH' => 'Penyebab: Kelainan Jantung dan Pembuluh Darah'],
            saring: function ($r) {
                if (self::tahun($r['Tahun'] ?? null) === 2025) {
                    $this->catatan['penyebab2025'] = 'Penyebab kematian ibu 2025 dilewati: isinya sama dengan data komplikasi kebidanan.';

                    return false;
                }

                return true;
            });
    }

    private function kbAktif(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenis Metode KB', ganti: self::awalanKb('KB Aktif '));
        $this->perPuskesmas($b, kolomNilai: 'Efek Samping Ber-KB', namaTetap: 'KB Aktif Mengalami Efek Samping');
        $this->perPuskesmas($b, kolomNilai: 'Kegagalan Ber-KB', namaTetap: 'KB Aktif Mengalami Kegagalan');
    }

    // ================================================================ USIA PRODUKTIF & LANJUT
    private function usiaProduktif(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Penduduk Usia Produktif (15–59 Tahun)');
    }

    private function skriningProduktif(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Usia Produktif Mendapat Skrining Kesehatan');
    }

    private function berisiko(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Usia Produktif Berisiko');
    }

    private function usiaLanjut(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Penduduk Usia Lanjut (60+ Tahun)');
    }

    private function skriningLansia(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Usia Lanjut Mendapat Skrining Kesehatan');
    }

    private function catinTerdaftar(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Catin Terdaftar di KUA/Lembaga Lain');
    }

    private function catinLayanan(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Catin Mendapat Layanan Kesehatan');
    }

    private function catinAnemia(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Catin Perempuan Anemia');
    }

    private function catinGizi(array $b): void
    {
        $this->perPuskesmas($b, namaTetap: 'Catin Perempuan Kurang Gizi');
    }

    // ================================================================ SARANA KESEHATAN
    private function sarana(array $b): void
    {
        $this->tingkatKota($b, 'Fasilitas Kesehatan', kolomNilai: 'Jumlah', ganti: ['Tempat Praktik Mandiri Pesawat' => 'Tempat Praktik Mandiri Perawat']);
    }

    private function kunjungan(array $b): void
    {
        self::wajib($b, ['Fasilitas', 'Jenis Fasilitas', 'Jumlah Kunjungan Rawat Jalan', 'Jumlah Kunjungan Rawat Inap']);
        foreach ($b as $r) {
            $th = self::tahun($r['Tahun'] ?? null);
            foreach (['Jumlah Kunjungan Rawat Jalan' => 'Kunjungan Rawat Jalan', 'Jumlah Kunjungan Rawat Inap' => 'Kunjungan Rawat Inap'] as $kol => $nama) {
                // Total kota tidak diperbaiki otomatis (RS Unimus 2024 tertulis 873.827, lihat laporan konversi)
                $this->tambah($nama, null, $th, $r[$kol], desimalAsli: true);
                if ($r['Jenis Fasilitas'] === 'Puskesmas') {
                    $this->tambah($nama . ' Puskesmas', self::pusk($r['Fasilitas']), $th, $r[$kol], "Kunjungan / {$r['Fasilitas']} / {$th}");
                }
            }
        }
    }

    private function posyandu(array $b): void
    {
        $this->perPuskesmas($b, kolomNilai: 'Jumlah', kategori: 'Kategori');
    }

    // ================================================================ PEMBIAYAAN
    private function anggaran(array $b): void
    {
        self::wajib($b, ['Sumber Biaya', 'Jumlah Biaya', 'Alokasi Anggaran Kesehatan']);
        $sumber = ['APBD KAB/KOTA' => 'Anggaran APBD Kab/Kota', 'APBD PROVINSI' => 'Anggaran APBD Provinsi', 'APBN' => 'Anggaran APBN'];
        foreach ($b as $r) {
            $th = self::tahun($r['Tahun'] ?? null);
            $v = $r['Jumlah Biaya'];
            if (! $r['Sumber Biaya'] || $v === null) {
                continue;
            }
            if (! isset($sumber[$r['Sumber Biaya']])) {
                $this->catatan[] = "Sumber biaya tidak dikenal dilewati: {$r['Sumber Biaya']}";

                continue;
            }
            $this->tambah($sumber[$r['Sumber Biaya']], null, $th, $v, "Anggaran / {$th}");
            $this->tambah(self::rapi($r['Alokasi Anggaran Kesehatan']), null, $th, $v, "Anggaran / {$th}");
        }
    }

    private function jkn(array $b): void
    {
        $this->tingkatKota($b, 'Jenis Kepersetaan', kolomNilai: 'Jumlah', awalan: 'Peserta ', ganti: [
            'Peserta NON PBI PPU' => 'Peserta Non PBI PPU', 'Peserta NON PBI PBPU' => 'Peserta Non PBI PBPU', 'Peserta NON PBI BP' => 'Peserta Non PBI BP',
        ]);
    }

    // ================================================================ GAMBARAN UMUM
    private function wilayah(array $b): void
    {
        self::wajib($b, ['Kecamatan', 'Luas Wilayah (km2)', 'Jumlah Kelurahan', 'Jumlah Penduduk', 'Jumlah Rumah Tangga']);
        $w = [];
        foreach ($b as $r) {
            $th = self::tahun($r['Tahun'] ?? null);
            if (! $th || ! $r['Kecamatan']) {
                continue;
            }
            $k = self::kec($r['Kecamatan']);
            // Luas wilayah memang pecahan (km²), jadi tidak "diperbaiki" sebagai titik ribuan
            $w[$th]['luas'] = ($w[$th]['luas'] ?? 0) + (float) $r['Luas Wilayah (km2)'];
            $w[$th]['kelurahan'] = ($w[$th]['kelurahan'] ?? 0) + (float) $r['Jumlah Kelurahan'];
            $w[$th]['penduduk'] = ($w[$th]['penduduk'] ?? 0) + (float) $r['Jumlah Penduduk'];
            $w[$th]['rt'] = ($w[$th]['rt'] ?? 0) + (float) ($r['Jumlah Rumah Tangga'] ?? 0);
            $this->tambah("Kecamatan {$k}", null, $th, $r['Jumlah Penduduk'], "Gambaran Umum / {$k} / {$th}");
        }
        foreach ($w as $th => $x) {
            $this->tambah('Luas Wilayah', null, $th, round($x['luas'], 2), desimalAsli: true);
            $this->tambah('Jumlah Kelurahan', null, $th, $x['kelurahan']);
            $this->tambah('Jumlah Penduduk', null, $th, $x['penduduk']);
            $this->tambah('Kepadatan Penduduk', null, $th, round($x['penduduk'] / $x['luas'], 1), desimalAsli: true);
            // Jumlah rumah tangga 2023–2024 tertulis 0 (tidak tersedia), jadi tidak dimasukkan
            if ($x['rt']) {
                $this->tambah('Jumlah Rumah Tangga', null, $th, $x['rt']);
                $this->tambah('Rata-Rata Jiwa per Rumah Tangga', null, $th, round($x['penduduk'] / $x['rt'], 2), desimalAsli: true);
            }
        }
    }

    private function kelompokUmur(array $b): void
    {
        self::wajib($b, ['Kelompok Umur', 'Jumlah Laki-Laki', 'Jumlah Perempuan']);
        foreach (['Laki-Laki', 'Perempuan'] as $jk) {
            foreach ($b as $r) {
                $umur = preg_replace('/\s*-\s*/', '–', trim((string) $r['Kelompok Umur']));
                $th = self::tahun($r['Tahun'] ?? null);
                $this->tambah("{$jk} {$umur} Tahun", null, $th, $r["Jumlah {$jk}"], "Kelompok Umur / {$jk} {$umur} / {$th}");
            }
        }
    }

    private function pendidikan(array $b): void
    {
        self::wajib($b, ['Jenis Kelamin', 'Pendidikan Tertinggi Yang Ditamatkan', 'Jumlah']);
        foreach (['Laki-Laki', 'Perempuan'] as $jk) {
            foreach ($b as $r) {
                if ($r['Jenis Kelamin'] !== $jk) {
                    continue;
                }
                $pend = $r['Pendidikan Tertinggi Yang Ditamatkan'] === 'Akademi/Dimploma III' ? 'Akademi/Diploma III' : $r['Pendidikan Tertinggi Yang Ditamatkan'];
                $th = self::tahun($r['Tahun'] ?? null);
                $this->tambah("{$jk}: {$pend}", null, $th, $r['Jumlah'], "Pendidikan / {$jk}: {$pend} / {$th}");
            }
        }
    }

    // ================================================================ KESEHATAN LINGKUNGAN
    // Kedua file tidak punya kolom Tahun. Isinya blok-blok berurutan: blok pertama 2024, blok kedua 2025, dan seterusnya.

    private function tahunBlok(array &$hitung, string $kunci): int
    {
        $hitung[$kunci] = ($hitung[$kunci] ?? 0) + 1;

        return self::TAHUN_AWAL_LINGKUNGAN + $hitung[$kunci] - 1;
    }

    private function aksesSanitasi(array $b): void
    {
        self::wajib($b, ['PUSKESMAS', 'KK DENGAN AKSES TERHADAP FASILITAS SANITASI']);
        $hitung = [];
        foreach ($b as $r) {
            if (! $r['PUSKESMAS']) {
                continue; // baris terakhir = total
            }
            $p = self::pusk($r['PUSKESMAS']);
            $th = $this->tahunBlok($hitung, $p);
            $this->tambah('KK dengan Akses Fasilitas Sanitasi', $p, $th, $r['KK DENGAN AKSES TERHADAP FASILITAS SANITASI'], "Akses Sanitasi / {$p} / {$th}");
        }
        $this->catatan['blok'] = 'File ini tidak punya kolom Tahun: blok data pertama dianggap ' . self::TAHUN_AWAL_LINGKUNGAN . ', blok berikutnya tahun sesudahnya.';
    }

    private function stbm(array $b): void
    {
        // Judul kolom PUSKESMAS dan KECAMATAN di file ini tertukar: kolom "KECAMATAN" berisi nama puskesmas
        self::wajib($b, ['KECAMATAN', 'KATEGORI', 'JUMLAH']);
        $nama = ['KK STOP BABS (SBS)' => 'KK Stop Buang Air Besar Sembarangan (SBS)', 'KK CTPS' => 'KK Cuci Tangan Pakai Sabun (CTPS)',
            'KK PAMMRT' => 'KK Pengelolaan Air Minum dan Makanan RT (PAMMRT)', 'KK PSRT' => 'KK Pengelolaan Sampah RT (PSRT)',
            'KK PALDRT' => 'KK Pengelolaan Limbah Cair RT (PALDRT)', 'DESA 5 PILAR STBM' => 'Kelurahan 5 Pilar STBM'];
        $hitung = [];
        foreach ($b as $r) {
            if (! $r['KECAMATAN'] || ! isset($nama[$r['KATEGORI']])) {
                continue;
            }
            $p = self::pusk($r['KECAMATAN']);
            $th = $this->tahunBlok($hitung, $p . '|' . $r['KATEGORI']);
            $this->tambah($nama[$r['KATEGORI']], $p, $th, $r['JUMLAH'], "STBM / {$p} / {$th}");
        }
        $this->catatan['blok'] = 'File ini tidak punya kolom Tahun: blok data pertama dianggap ' . self::TAHUN_AWAL_LINGKUNGAN . ', blok berikutnya tahun sesudahnya.';
    }

    // ================================================================ PENGENDALIAN PENYAKIT
    private function tbc(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenis Kelamin', ganti: self::gantiJk('Kasus TBC '));
    }

    private function tbcBerhasil(array $b): void
    {
        $this->perPuskesmas($b, kategori: 'Jenis Kelamin', ganti: self::gantiJk('TBC Berhasil Diobati '));
    }

    private function pneumonia(array $b): void
    {
        // Beberapa baris pneumonia 2025 tertulis dua kali (nilainya 0); hanya kemunculan pertama yang dipakai
        self::wajib($b, ['Puskesmas', 'Kategori', 'Jenis Kelamin', 'Total']);
        $sudah = [];
        foreach ($b as $r) {
            $th = self::tahun($r['Tahun'] ?? null);
            $p = self::pusk($r['Puskesmas']);
            $nama = ($r['Kategori'] === 'Pneunomia Berat' ? 'Pneumonia Berat ' : 'Pneumonia ') . (self::JK[$r['Jenis Kelamin']] ?? self::judul($r['Jenis Kelamin']));
            if (isset($sudah["{$nama}|{$p}|{$th}"])) {
                continue;
            }
            $sudah["{$nama}|{$p}|{$th}"] = true;
            $this->tambah($nama, $p, $th, $r['Total'], "Pneumonia / {$p} / {$th}");
        }
    }

    private function diare(array $b): void
    {
        self::wajib($b, ['Puskesmas', 'Kategori', 'Pelayanan', 'Total']);
        foreach ($b as $r) {
            $nama = 'Diare ' . ($r['Kategori'] === 'SEMUA UMUR' ? 'Semua Umur' : 'Balita') . ' ' . ($r['Pelayanan'] === 'DILAYANI' ? 'Dilayani' : 'Mendapat Oralit');
            $this->tambah($nama, self::pusk($r['Puskesmas']), self::tahun($r['Tahun'] ?? null), $r['Total'], "Diare / {$r['Puskesmas']}");
        }
    }

    private function kustaBaru(array $b): void
    {
        $this->perPuskesmas($b, kolomNilai: 'TOTAL', kategori: 'JENIS KELAMIN', ganti: self::gantiJk('Kasus Baru Kusta '), kolomPusk: 'PUSKESMAS');
    }

    private function kustaRft(array $b): void
    {
        $this->perPuskesmas($b, kolomNilai: 'JML PENDERITA RFT', kategori: 'PENDERITA KUSTA SELESAI BEROBAT', kolomPusk: 'PUSKESMAS',
            ganti: ['KUSTA (PB)' => 'Kusta PB Selesai Berobat', 'KUSTA (MB)' => 'Kusta MB Selesai Berobat']);
    }

    private function hiv(array $b): void
    {
        self::wajib($b, ['Kelompok Umur', 'Jenis Kelamin', 'Total']);
        foreach ($b as $r) {
            $jk = self::JK[$r['Jenis Kelamin']] ?? self::judul($r['Jenis Kelamin']);
            $umur = preg_replace('/\s*-\s*/', '–', trim(str_replace(' TAHUN', '', (string) $r['Kelompok Umur'])));
            $umur = str_replace(['≤ ', '≥ '], ['≤', '≥'], $umur);
            $th = self::tahun($r['Tahun'] ?? null);
            $this->tambah("HIV {$jk} {$umur} Tahun", null, $th, $r['Total'], "HIV / {$jk} {$umur} / {$th}");
        }
    }

    private function hepatitis(array $b): void
    {
        $this->perPuskesmas($b, kolomNilai: 'TOTAL', namaTetap: 'Ibu Hamil Diperiksa Hepatitis', kolomPusk: 'PUSKESMAS');
    }

    // ================================================================ SDM KESEHATAN
    private function sdm(array $b): void
    {
        self::wajib($b, ['Unit Kerja', 'Jenis Unit Kerja', 'Tenaga Kesehatan', 'Total']);
        $namaTenaga = ['DR SPESIALIS' => 'Dokter Spesialis', 'TENAGA KESEHATAN LLINGKUNGAN' => 'Tenaga Kesehatan Lingkungan',
            'TENAGA PSIKOLOGIS KLINIS' => 'Tenaga Psikologi Klinis', 'TENAGA PSIKOLOGI KLINIS' => 'Tenaga Psikologi Klinis'];
        $namaUnit = ['Ngemplak S' => 'Ngemplak Simongan', 'Plamongan sari' => 'Plamongan Sari'];
        $dilewati = [];
        foreach ($b as $r) {
            $th = self::tahun($r['Tahun'] ?? null);
            if (! $th) {
                continue;
            }
            $kat = self::rapi($r['Tenaga Kesehatan']);
            $tenaga = $namaTenaga[$kat] ?? self::judul($kat);
            $unit = self::rapi($r['Unit Kerja']);
            if (trim((string) $r['Jenis Unit Kerja']) === 'Puskesmas') {
                $p = preg_replace('/^Puskesmas /', '', $unit);
                $p = $namaUnit[$p] ?? $p;
                if (! in_array($p, $this->puskesmasTerdaftar, true)) {
                    $dilewati[$p] = true; // unit yang bukan puskesmas terdaftar tidak dimasukkan (lihat laporan konversi)

                    continue;
                }
                $this->tambah($tenaga, $p, $th, $r['Total'], "SDM / {$unit} / {$th}");
            } else {
                $this->tambah("{$tenaga} di Rumah Sakit", null, $th, $r['Total'], "SDM / {$unit} / {$th}");
            }
        }
        if ($dilewati) {
            $this->catatan[] = 'Unit kerja yang bukan puskesmas terdaftar dilewati: ' . implode(', ', array_keys($dilewati));
        }
    }
}
