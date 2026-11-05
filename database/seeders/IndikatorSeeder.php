<?php

namespace Database\Seeders;

use App\Models\Indikator;
use Illuminate\Database\Seeder;

/**
 * Daftar indikator sesuai spreadsheet Profil Kesehatan Dinkes (dari database/data/indikator.csv).
 * Indikator baru bisa ditambahkan di file itu atau lewat menu "Indikator" di panel admin.
 */
class IndikatorSeeder extends Seeder
{
    use BacaCsv;

    public function run(): void
    {
        foreach ($this->bacaCsv('indikator.csv') as $i => $r) {
            Indikator::updateOrCreate(['nama' => $r['nama']], [
                'menu' => $r['menu'],
                'sub_menu' => $r['sub_menu'],
                'satuan' => $r['satuan'],
                'tingkat' => $r['tingkat'],
                'urutan' => $i + 1,
            ]);
        }
    }
}
