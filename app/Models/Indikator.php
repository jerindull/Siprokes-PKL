<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indikator extends Model
{
    /**
     * Tab menu di dashboard, urut seperti Profil Kesehatan.
     * Kesehatan Anak, Ibu, dan Usia Produktif & Lanjut = bagian Kesehatan Keluarga.
     */
    public const MENU = [
        'gambaran_umum' => 'Gambaran Umum',
        'kesehatan_anak' => 'Kesehatan Anak',
        'kesehatan_ibu' => 'Kesehatan Ibu',
        'usia_produktif_lanjut' => 'Usia Produktif & Lanjut',
        'pengendalian_penyakit' => 'Pengendalian Penyakit',
        'kesehatan_lingkungan' => 'Kesehatan Lingkungan',
        'sarana_kesehatan' => 'Sarana Kesehatan',
        'sdm_kesehatan' => 'SDM Kesehatan',
        'pembiayaan_kesehatan' => 'Pembiayaan Kesehatan',
    ];

    /** Satuan yang angkanya masuk akal dijumlahkan dalam satu kelompok (untuk kartu "Total ..."). */
    public const SATUAN_BISA_DIJUMLAH = ['unit', 'rupiah', 'jiwa', 'kasus', 'peserta', 'kunjungan', 'tenaga'];

    public const TINGKAT = [
        'puskesmas' => 'Per Puskesmas',
        'kota' => 'Tingkat Kota',
    ];

    protected $fillable = ['menu', 'sub_menu', 'nama', 'satuan', 'tingkat', 'urutan'];

    public function dataKesehatan(): HasMany
    {
        return $this->hasMany(DataKesehatan::class);
    }

    public function getMenuLabelAttribute(): string
    {
        return self::MENU[$this->menu] ?? $this->menu;
    }

    public function isPerPuskesmas(): bool
    {
        return $this->tingkat === 'puskesmas';
    }
}
