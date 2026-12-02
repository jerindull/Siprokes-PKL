<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\FileUploadController;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Penyimpanan file upload sementara Livewire dengan nama file yang pendek.
 *
 * Livewire menyimpan file sementara dengan nama "<acak>-meta<nama asli dalam base64>-.<ekstensi>". Nama file
 * spreadsheet Tableau Dinkes bisa sampai 170 karakter, sehingga nama simpanan itu melebihi batas sistem file
 * (255 karakter di Linux, dan path lengkap ±260 karakter di Windows) lalu upload gagal tanpa pesan yang jelas.
 *
 * Di sini nama asli yang panjang dipendekkan di nama simpanan, sedangkan nama lengkapnya disimpan di cache
 * (lihat namaAsli()) karena nama lengkap dibutuhkan untuk mengenali jenis spreadsheet Tableau.
 */
class UnggahFileLivewire extends FileUploadController
{
    public const MAKS_NAMA = 60;

    public function validateAndStore($files, $disk)
    {
        Validator::make(['files' => $files], [
            'files.*' => FileUploadConfiguration::rules(),
        ])->validate();

        return collect($files)->map(function ($file) use ($disk) {
            $hash = Str::random(30);
            $nama = $file->getClientOriginalName();
            $ekstensi = $file->getClientOriginalExtension();
            if (mb_strlen($nama) > self::MAKS_NAMA) {
                Cache::put("unggah-nama:{$hash}", $nama, now()->addDay());
                $nama = mb_substr(pathinfo($nama, PATHINFO_FILENAME), 0, self::MAKS_NAMA - 10) . '.' . $ekstensi;
            }
            $simpan = $hash . str('-meta' . base64_encode($nama) . '-')->replace('/', '_') . '.' . $ekstensi;

            return $file->storeAs('/' . FileUploadConfiguration::path(), $simpan, ['disk' => $disk]);
        })->map(fn ($path) => str_replace(FileUploadConfiguration::path('/'), '', $path))
          ->map(fn ($path) => TemporaryUploadedFile::signPath($path))
          ->all();
    }

    /** Nama asli file yang diupload, termasuk nama panjang yang dipendekkan saat disimpan. */
    public static function namaAsli(TemporaryUploadedFile $file): string
    {
        return Cache::get('unggah-nama:' . substr($file->getFilename(), 0, 30))
            ?? ($file->getClientOriginalName() ?: $file->getFilename());
    }
}
