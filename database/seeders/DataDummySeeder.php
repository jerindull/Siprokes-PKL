<?php

namespace Database\Seeders;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY (ACAK) untuk keperluan demo dan pengembangan.
 * Angka di sini BUKAN data resmi Dinas Kesehatan Kota Semarang.
 * Data asli dimasukkan lewat fitur "Import CSV" di panel admin.
 */
class DataDummySeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2025); // supaya angka acaknya selalu sama setiap kali seeding

        $ind = Indikator::pluck('id', 'nama');
        $rows = [];
        $now = now();

        $simpan = function (string $nama, ?int $puskesmasId, int $tahun, float $nilai) use (&$rows, $ind, $now) {
            $rows[] = [
                'indikator_id' => $ind[$nama],
                'puskesmas_id' => $puskesmasId,
                'tahun' => $tahun,
                'nilai' => round($nilai),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        };

        $acak = fn (float $min, float $max) => $min + (mt_rand() / mt_getrandmax()) * ($max - $min);

        // ---------- Indikator per puskesmas ----------
        foreach (Puskesmas::all() as $p) {
            $basisLahir = $acak(150, 1400);

            foreach ([2024, 2025] as $tahun) {
                $faktor = $tahun === 2024 ? 1 : $acak(0.95, 1.08);
                $lahir = $basisLahir * $faktor;
                $kn1 = $lahir * $acak(0.9, 1.0);
                $ibuHamil = $lahir * $acak(1.05, 1.15);

                $simpan('Lahir Hidup', $p->id, $tahun, $lahir);
                $simpan('Lahir Mati', $p->id, $tahun, $lahir * $acak(0.002, 0.01));
                $simpan('Kunjungan Neonatal Pertama (KN1)', $p->id, $tahun, $kn1);
                $simpan('Kunjungan Neonatal Lengkap', $p->id, $tahun, $kn1 * $acak(0.85, 1.0));
                $simpan('Bayi Berat Badan Lahir Rendah (BBLR)', $p->id, $tahun, $lahir * $acak(0.01, 0.04));
                $simpan('Bayi Baru Lahir Mendapat IMD', $p->id, $tahun, $lahir * $acak(0.5, 0.9));
                $simpan('Bayi <6 Bulan Mendapat ASI Eksklusif', $p->id, $tahun, $lahir * $acak(0.45, 0.85));
                $simpan('Imunisasi Dasar Lengkap', $p->id, $tahun, $lahir * $acak(0.85, 1.0));
                $simpan('Balita Gizi Kurang (BB/TB)', $p->id, $tahun, $lahir * $acak(0.02, 0.08));
                $simpan('Balita Pendek (TB/U)', $p->id, $tahun, $lahir * $acak(0.03, 0.12));
                $simpan('Jumlah Ibu Hamil', $p->id, $tahun, $ibuHamil);
                $simpan('Ibu Hamil Mendapat Pelayanan K6', $p->id, $tahun, $ibuHamil * $acak(0.75, 0.98));
                $simpan('Persalinan di Fasilitas Kesehatan', $p->id, $tahun, $lahir * $acak(0.95, 1.0));
                $simpan('Kematian Ibu', $p->id, $tahun, $acak(0, 1.6));
            }
        }

        // ---------- Indikator tingkat kota ----------
        $kota = [
            // nama => [nilai 2024, perubahan 2025 (min, max)]
            'Apotek' => [400, 0.0, 0.06],
            'Klinik Pratama' => [280, 0.0, 0.06],
            'Klinik Utama' => [90, 0.0, 0.08],
            'Rumah Sakit Umum' => [25, 0.0, 0.05],
            'Rumah Sakit Khusus' => [12, 0.0, 0.1],
            'Puskesmas Rawat Inap' => [10, 0, 0],
            'Puskesmas Non Rawat Inap' => [27, 0, 0],
            'Puskesmas Pembantu' => [35, 0, 0],
            'Kunjungan Rawat Jalan' => [3_300_000, 0.0, 0.07],
            'Kunjungan Rawat Inap' => [320_000, 0.0, 0.07],
            'Anggaran APBD Kab/Kota' => [1_100_000_000_000, -0.05, 0.08],
            'Anggaran APBD Provinsi' => [6_000_000_000, -0.1, 0.1],
            'Anggaran APBN' => [250_000_000_000, -0.05, 0.08],
            'Peserta PBI APBN' => [680_000, -0.02, 0.03],
            'Peserta PBI APBD' => [280_000, 0.0, 0.05],
            'Peserta Non PBI PPU' => [1_060_000, 0.0, 0.03],
            'Peserta Non PBI PBPU' => [410_000, 0.0, 0.03],
            'Peserta Non PBI BP' => [90_000, -0.02, 0.02],
        ];

        foreach ($kota as $nama => [$nilai2024, $min, $max]) {
            $simpan($nama, null, 2024, $nilai2024);
            $simpan($nama, null, 2025, $nilai2024 * (1 + $acak($min, $max)));
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DataKesehatan::insert($chunk);
        }
    }
}
