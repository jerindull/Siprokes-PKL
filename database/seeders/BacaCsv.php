<?php

namespace Database\Seeders;

/** Membaca file CSV di database/data menjadi array asosiatif (baris pertama = nama kolom). */
trait BacaCsv
{
    protected function bacaCsv(string $file): array
    {
        $path = database_path('data/' . $file);
        $handle = fopen($path, 'r');
        $kolom = fgetcsv($handle, escape: '\\');
        $kolom[0] = preg_replace('/^\xEF\xBB\xBF/', '', $kolom[0]); // buang BOM kalau ada

        $baris = [];
        while (($r = fgetcsv($handle, escape: '\\')) !== false) {
            if ($r === [null]) {
                continue;
            }
            $baris[] = array_combine($kolom, $r);
        }
        fclose($handle);

        return $baris;
    }
}
