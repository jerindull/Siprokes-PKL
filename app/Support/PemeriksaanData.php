<?php

namespace App\Support;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Illuminate\Support\Collection;

/**
 * Pemeriksaan kualitas data otomatis untuk satu tahun.
 *
 * Mencari pola yang selama PKL ditemukan secara manual, misalnya data yang semuanya 0,
 * data yang disalin dari tahun lalu, lonjakan yang tidak wajar, dan dua indikator yang isinya sama persis.
 * Hasilnya adalah "temuan" yang perlu dicek ke Dinas Kesehatan, bukan vonis bahwa datanya salah.
 */
class PemeriksaanData
{
    public const TINGKAT = [
        'tinggi' => 'Segera dicek',
        'sedang' => 'Perlu dicek',
    ];

    public const JENIS = [
        'semua_nol' => 'Semua bernilai 0',
        'sama_tahun_lalu' => 'Sama persis dengan tahun lalu',
        'lonjakan' => 'Perubahan tidak wajar',
        'indikator_kembar' => 'Dua indikator isinya sama',
        'kurang_lengkap' => 'Data kurang lengkap',
    ];

    /** Kenaikan lebih dari 3x (300%) atau penurunan lebih dari 75% dianggap tidak wajar. */
    public const BATAS_NAIK = 3.0;

    public const BATAS_TURUN = 0.25;

    /** Total tahun lalu minimal sekian supaya perubahan dari angka kecil (misalnya 1 → 5) tidak ikut ditandai. */
    public const MINIMAL_PEMBANDING = 20;

    /** @var array<int, array<int|string, float>> indikator_id => [puskesmas_id atau 'kota' => nilai] */
    private array $ini = [];

    private array $lalu = [];

    private Collection $indikator;

    public function periksa(int $tahun): Collection
    {
        $this->indikator = Indikator::orderBy('menu')->orderBy('urutan')->get()->keyBy('id');
        $this->ini = $this->muat($tahun);
        $this->lalu = $this->muat($tahun - 1);

        $temuan = collect();
        foreach ($this->indikator as $ind) {
            $temuan = $temuan->merge($this->periksaIndikator($ind, $tahun));
        }
        $temuan = $temuan->merge($this->periksaKelompokKota($tahun));
        $temuan = $temuan->merge($this->periksaIndikatorKembar($tahun));

        $urutMenu = array_flip(array_keys(Indikator::MENU));
        $urutJenis = array_flip(array_keys(self::JENIS));

        return $temuan->sortBy([
            fn ($a, $b) => ($b['tingkat'] === 'tinggi') <=> ($a['tingkat'] === 'tinggi'),
            fn ($a, $b) => ($urutMenu[$a['menu']] ?? 99) <=> ($urutMenu[$b['menu']] ?? 99),
            fn ($a, $b) => $urutJenis[$a['jenis']] <=> $urutJenis[$b['jenis']],
        ])->values();
    }

    private function muat(int $tahun): array
    {
        $hasil = [];
        DataKesehatan::where('tahun', $tahun)->get(['indikator_id', 'puskesmas_id', 'nilai'])
            ->each(function ($d) use (&$hasil) {
                $hasil[$d->indikator_id][$d->puskesmas_id ?? 'kota'] = (float) $d->nilai;
            });

        return $hasil;
    }

    private function periksaIndikator(Indikator $ind, int $tahun): array
    {
        $ini = $this->ini[$ind->id] ?? [];
        $lalu = $this->lalu[$ind->id] ?? [];
        if (! $ini) {
            return [];
        }

        $temuan = [];
        $totalIni = array_sum($ini);
        $totalLalu = array_sum($lalu);
        $perPuskesmas = $ind->tingkat === 'puskesmas';

        // 1. Semua nilai 0, padahal tahun lalu ada isinya.
        //    Untuk data tingkat kota (misalnya penyebab kematian), angka kecil yang menjadi 0 masih wajar.
        if ($totalIni == 0 && $totalLalu >= ($perPuskesmas ? 5 : self::MINIMAL_PEMBANDING)) {
            $temuan[] = $this->temuan($ind, 'semua_nol', 'tinggi',
                ($perPuskesmas ? 'Semua ' . count($ini) . ' puskesmas bernilai 0' : 'Nilainya 0') .
                ', padahal tahun ' . ($tahun - 1) . ' berjumlah ' . Angka::bulat($totalLalu) . '.',
                $totalIni, $totalLalu);

            return $temuan; // temuan lain untuk indikator ini tidak perlu ditampilkan lagi
        }

        // 2. Data per puskesmas sama persis dengan tahun lalu (kemungkinan disalin)
        if ($perPuskesmas && $totalIni > 0 && count($ini) >= 5 && $this->samaPersis($ini, $lalu)) {
            $temuan[] = $this->temuan($ind, 'sama_tahun_lalu', 'sedang',
                'Nilai ' . count($ini) . ' puskesmas sama persis dengan tahun ' . ($tahun - 1) .
                ' (total ' . Angka::bulat($totalIni) . '). Kemungkinan data disalin.', $totalIni, $totalLalu);
        }

        // 3. Lonjakan atau penurunan tidak wajar
        if ($totalLalu >= self::MINIMAL_PEMBANDING && $totalIni > 0) {
            $rasio = $totalIni / $totalLalu;
            if ($rasio > self::BATAS_NAIK || $rasio < self::BATAS_TURUN) {
                $persen = ($rasio - 1) * 100;
                $temuan[] = $this->temuan($ind, 'lonjakan', $rasio > 10 || $rasio < 0.1 ? 'tinggi' : 'sedang',
                    ($rasio > 1 ? 'Naik ' : 'Turun ') . Angka::bulat(round(abs($persen))) . '% dari ' .
                    Angka::bulat($totalLalu) . ' (' . ($tahun - 1) . ') menjadi ' . Angka::bulat($totalIni) . '.', $totalIni, $totalLalu);
            }
        }

        // 4. Jumlah puskesmas yang terisi berkurang dibanding tahun lalu
        if ($perPuskesmas && count($lalu) - count($ini) >= 3) {
            $temuan[] = $this->temuan($ind, 'kurang_lengkap', 'sedang',
                'Hanya ' . count($ini) . ' puskesmas yang terisi, tahun ' . ($tahun - 1) . ' ada ' . count($lalu) . ' puskesmas.',
                $totalIni, $totalLalu);
        }

        return $temuan;
    }

    /** Kelompok indikator tingkat kota (misalnya penduduk per kecamatan) yang semuanya sama dengan tahun lalu. */
    private function periksaKelompokKota(int $tahun): array
    {
        $temuan = [];
        $kelompok = $this->indikator->where('tingkat', 'kota')->groupBy(fn ($i) => $i->menu . '|' . $i->sub_menu);

        foreach ($kelompok as $items) {
            if ($items->count() < 3) {
                continue;
            }
            $ini = [];
            $lalu = [];
            foreach ($items as $i) {
                if (isset($this->ini[$i->id]['kota'], $this->lalu[$i->id]['kota'])) {
                    $ini[$i->id] = $this->ini[$i->id]['kota'];
                    $lalu[$i->id] = $this->lalu[$i->id]['kota'];
                }
            }
            if (count($ini) >= 3 && count($ini) === $items->count() && array_sum($ini) > 0 && $this->samaPersis($ini, $lalu)) {
                $pertama = $items->first();
                $temuan[] = [
                    'jenis' => 'sama_tahun_lalu',
                    'tingkat' => 'sedang',
                    'menu' => $pertama->menu,
                    'kelompok' => $pertama->sub_menu,
                    'indikator' => $pertama->sub_menu . ' (' . count($ini) . ' indikator)',
                    'indikator_id' => null,
                    'keterangan' => 'Ke-' . count($ini) . ' angka sama persis dengan tahun ' . ($tahun - 1) .
                        ' (total ' . Angka::bulat(array_sum($ini)) . '). Kemungkinan data disalin.',
                    'nilai' => array_sum($ini),
                    'lalu' => array_sum($lalu),
                ];
            }
        }

        return $temuan;
    }

    /**
     * Indikator per puskesmas dalam satu menu yang nilainya sama persis di semua puskesmas.
     * Indikator yang isinya sama dikumpulkan dalam satu temuan, misalnya "Lahir Hidup = KN1 = KN Lengkap".
     */
    private function periksaIndikatorKembar(int $tahun): array
    {
        $temuan = [];
        $minimal = min(10, Puskesmas::count());

        foreach ($this->indikator->where('tingkat', 'puskesmas')->groupBy('menu') as $items) {
            $kelompok = [];
            foreach ($items as $i) {
                $nilai = $this->ini[$i->id] ?? [];
                if (count($nilai) < $minimal || array_sum($nilai) <= 0) {
                    continue;
                }
                ksort($nilai);
                $kelompok[json_encode($nilai)][] = $i;
            }

            foreach ($kelompok as $kunci => $sama) {
                if (count($sama) < 2) {
                    continue;
                }
                $nilai = json_decode($kunci, true);
                $temuan[] = [
                    'jenis' => 'indikator_kembar',
                    'tingkat' => 'sedang',
                    'menu' => $sama[0]->menu,
                    'kelompok' => $sama[0]->sub_menu,
                    'indikator' => collect($sama)->pluck('nama')->join(' = '),
                    'indikator_id' => $sama[0]->id,
                    'keterangan' => (count($sama) === 2 ? 'Kedua' : 'Ke-' . count($sama)) . ' indikator bernilai sama persis di ' .
                        count($nilai) . ' puskesmas (total ' . Angka::bulat(array_sum($nilai)) . '). Pastikan memang sama, bukan salah salin.',
                    'nilai' => array_sum($nilai),
                    'lalu' => null,
                ];
            }
        }

        return $temuan;
    }

    private function samaPersis(array $a, array $b): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $k => $v) {
            if (! array_key_exists($k, $b) || abs($v - $b[$k]) > 1e-9) {
                return false;
            }
        }

        return true;
    }

    private function temuan(Indikator $ind, string $jenis, string $tingkat, string $keterangan, ?float $nilai, ?float $lalu): array
    {
        return [
            'jenis' => $jenis,
            'tingkat' => $tingkat,
            'menu' => $ind->menu,
            'kelompok' => $ind->sub_menu,
            'indikator' => $ind->nama,
            'indikator_id' => $ind->id,
            'keterangan' => $keterangan,
            'nilai' => $nilai,
            'lalu' => $lalu,
        ];
    }
}
