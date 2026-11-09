<?php

namespace App\Support;

/** Format angka gaya Indonesia: 17.531 · Rp1,18 triliun · 3,4 juta */
class Angka
{
    public static function bulat(float $n): string
    {
        // Angka kecil yang memang pecahan (luas km², rata-rata jiwa per rumah tangga) tetap ditampilkan desimalnya
        if (abs($n) < 1000 && floor($n) != $n) {
            return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
        }

        return number_format($n, 0, ',', '.');
    }

    public static function singkat(float $n): string
    {
        $abs = abs($n);
        foreach ([[1e12, 'triliun'], [1e9, 'miliar'], [1e6, 'juta']] as [$batas, $kata]) {
            if ($abs >= $batas) {
                return rtrim(rtrim(number_format($n / $batas, 2, ',', '.'), '0'), ',') . ' ' . $kata;
            }
        }

        return self::bulat($n);
    }

    public static function dengan(float $n, string $satuan): string
    {
        return $satuan === 'rupiah' ? 'Rp' . self::singkat($n) : self::singkat($n);
    }

    /** Persentase perubahan dibanding tahun sebelumnya, null kalau tidak bisa dihitung. */
    public static function perubahan(?float $sekarang, ?float $sebelum): ?float
    {
        if ($sekarang === null || ! $sebelum) {
            return null;
        }

        return ($sekarang - $sebelum) / $sebelum * 100;
    }

    /** Keterangan perubahan dari tahun lalu dalam HTML, misalnya "▲ 3,2% dari 2024". */
    public static function ubahHtml(?float $ini, ?float $lalu, int $tahun, int $tahunLalu): string
    {
        if ($ini === null) {
            return '<span class="ubah kosong">belum ada data ' . $tahun . '</span>';
        }
        $p = self::perubahan($ini, $lalu);
        if ($p === null) {
            return '<span class="ubah kosong">belum ada data ' . $tahunLalu . '</span>';
        }
        $panah = $p > 0.05 ? '▲' : ($p < -0.05 ? '▼' : '=');

        return '<span class="ubah">' . $panah . ' ' . str_replace('.', ',', number_format(abs($p), 1)) . '% dari ' . $tahunLalu . '</span>';
    }
}
