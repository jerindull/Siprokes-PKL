<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Puskesmas extends Model
{
    protected $table = 'puskesmas';

    protected $fillable = [
        'nama', 'kecamatan',
        'alamat', 'latitude', 'longitude', 'telepon', 'rawat_inap', 'layanan_24_jam',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'rawat_inap' => 'boolean',
        'layanan_24_jam' => 'boolean',
    ];

    public function dataKesehatan(): HasMany
    {
        return $this->hasMany(DataKesehatan::class);
    }

    /** Sudah punya titik koordinat, jadi bisa dihitung jaraknya & dibuatkan rute. */
    public function punyaLokasi(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Tautan Google Maps berisi rute dari lokasi pengguna ke puskesmas ini (tanpa API key). */
    public function urlRute(): string
    {
        $tujuan = $this->punyaLokasi()
            ? $this->latitude . ',' . $this->longitude
            : 'Puskesmas ' . $this->nama . ', Semarang';

        return 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($tujuan) . '&travelmode=driving';
    }

    /** Tautan untuk melihat lokasi puskesmas di Google Maps. */
    public function urlPeta(): string
    {
        $q = $this->punyaLokasi()
            ? $this->latitude . ',' . $this->longitude
            : 'Puskesmas ' . $this->nama . ', Semarang';

        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($q);
    }

    /** Nomor telepon dalam format tautan tel: (hanya angka dan +). */
    public function telUri(): ?string
    {
        if (! $this->telepon) {
            return null;
        }
        $angka = preg_replace('/[^0-9+]/', '', $this->telepon);

        return $angka !== '' ? 'tel:' . $angka : null;
    }
}
