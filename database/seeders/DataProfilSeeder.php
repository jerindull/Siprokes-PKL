<?php

namespace Database\Seeders;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Data Profil Kesehatan Kota Semarang 2023–2025 hasil konversi spreadsheet Dinkes
 * (database/data/profil_kesehatan.csv, dibuat oleh tools/konversi_spreadsheet.py).
 */
class DataProfilSeeder extends Seeder
{
    use BacaCsv;

    /** Kalau diisi (misalnya 2024), data setelah tahun itu tidak dimasukkan. Dipakai oleh perintah siprokes:demo. */
    public static ?int $sampaiTahun = null;

    public function run(): void
    {
        $indikator = Indikator::pluck('id', 'nama');
        $puskesmas = Puskesmas::pluck('id', 'nama');
        $sampaiTahun = static::$sampaiTahun ?? PHP_INT_MAX;
        $sekarang = now();
        $rows = [];

        foreach ($this->bacaCsv('profil_kesehatan.csv') as $r) {
            if ((int) $r['tahun'] > $sampaiTahun) {
                continue;
            }
            if (! isset($indikator[$r['indikator']]) || ($r['puskesmas'] !== '' && ! isset($puskesmas[$r['puskesmas']]))) {
                throw new RuntimeException("Indikator/puskesmas tidak dikenal: {$r['indikator']} / {$r['puskesmas']}");
            }

            $rows[] = [
                'indikator_id' => $indikator[$r['indikator']],
                'puskesmas_id' => $r['puskesmas'] === '' ? null : $puskesmas[$r['puskesmas']],
                'tahun' => (int) $r['tahun'],
                'nilai' => (float) $r['nilai'],
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DataKesehatan::insert($chunk);
        }
    }
}
