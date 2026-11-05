<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataKesehatan extends Model
{
    protected $fillable = ['indikator_id', 'puskesmas_id', 'tahun', 'nilai'];

    protected $casts = [
        'tahun' => 'integer',
        'nilai' => 'float',
    ];

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class);
    }

    public function puskesmas(): BelongsTo
    {
        return $this->belongsTo(Puskesmas::class);
    }

    public function scopeTahun(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun', $tahun);
    }

    /** Daftar tahun yang tersedia, terbaru di atas. */
    public static function daftarTahun(): array
    {
        return static::query()->distinct()->orderByDesc('tahun')->pluck('tahun')->all();
    }
}
