<?php

namespace Database\Seeders;

use App\Models\Puskesmas;
use Illuminate\Database\Seeder;

/** 39 puskesmas Kota Semarang beserta kecamatannya (dari database/data/puskesmas.csv). */
class PuskesmasSeeder extends Seeder
{
    use BacaCsv;

    public function run(): void
    {
        foreach ($this->bacaCsv('puskesmas.csv') as $p) {
            Puskesmas::updateOrCreate(['nama' => $p['nama']], ['kecamatan' => $p['kecamatan']]);
        }
    }
}
