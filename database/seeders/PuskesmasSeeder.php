<?php

namespace Database\Seeders;

use App\Models\Puskesmas;
use Illuminate\Database\Seeder;

/**
 * 39 puskesmas Kota Semarang beserta kecamatan, alamat, koordinat, telepon,
 * dan status layanan (dari database/data/puskesmas.csv).
 *
 * Sumber lokasi: Google Maps & OpenStreetMap (dicek November 2026).
 * Telepon: Google Maps; yang kosong diisi dari daftar telepon puskesmas PPID Kota Semarang (2022).
 * Status rawat inap: puskesmas yang mencatat kunjungan rawat inap di data Profil Kesehatan 2023–2025.
 * Buka 24 jam: 10 puskesmas rawat inap yang diumumkan Dinkes Kota Semarang tetap buka 24 jam
 * (dinkes.semarangkota.go.id/content/post/309, April 2022). Data yang masih perlu dikonfirmasi
 * ada di docs/cek-data-puskesmas.xlsx; hasilnya diperbaiki lewat panel admin.
 */
class PuskesmasSeeder extends Seeder
{
    use BacaCsv;

    public function run(): void
    {
        foreach ($this->bacaCsv('puskesmas.csv') as $p) {
            $kosong = fn ($v) => ($v === null || trim($v) === '') ? null : trim($v);

            Puskesmas::updateOrCreate(['nama' => $p['nama']], [
                'kecamatan' => $p['kecamatan'],
                'alamat' => $kosong($p['alamat'] ?? null),
                'latitude' => $kosong($p['latitude'] ?? null),
                'longitude' => $kosong($p['longitude'] ?? null),
                'telepon' => $kosong($p['telepon'] ?? null),
                'rawat_inap' => (bool) ($p['rawat_inap'] ?? false),
                'layanan_24_jam' => (bool) ($p['layanan_24_jam'] ?? false),
            ]);
        }
    }
}
