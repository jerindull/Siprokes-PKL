<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Puskesmas extends Model
{
    protected $table = 'puskesmas';

    /**
     * Titik tengah tiap kecamatan (dihitung dari batas wilayah Kemendagri), dipakai sebagai cadangan
     * di halaman Cari Puskesmas kalau lokasi GPS tidak bisa diambil: pengunjung memilih kecamatannya,
     * lalu jarak dihitung dari titik ini.
     */
    public const PUSAT_KECAMATAN = [
        'Banyumanik' => [-7.0699, 110.4206],
        'Candisari' => [-7.0159, 110.4277],
        'Gajahmungkur' => [-7.0128, 110.4056],
        'Gayamsari' => [-6.9797, 110.4467],
        'Genuk' => [-6.9634, 110.4769],
        'Gunungpati' => [-7.0649, 110.3753],
        'Mijen' => [-7.0529, 110.3160],
        'Ngaliyan' => [-7.0001, 110.3273],
        'Pedurungan' => [-7.0022, 110.4740],
        'Semarang Barat' => [-6.9788, 110.3843],
        'Semarang Selatan' => [-6.9969, 110.4246],
        'Semarang Tengah' => [-6.9803, 110.4210],
        'Semarang Timur' => [-6.9727, 110.4371],
        'Semarang Utara' => [-6.9582, 110.4173],
        'Tembalang' => [-7.0485, 110.4610],
        'Tugu' => [-6.9619, 110.3299],
    ];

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
