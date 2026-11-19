<?php

use Database\Seeders\DataProfilSeeder;
use Illuminate\Support\Facades\Artisan;

/*
 * Menyiapkan skenario demo expo:
 * database dikosongkan lalu diisi data 2023–2024 saja, sehingga data 2025
 * bisa diupload langsung di depan pengunjung (contoh-excel/profil-kesehatan-2025.xlsx).
 */
Artisan::command('siprokes:demo {--sampai=2024 : Tahun terakhir yang dimasukkan}', function () {
    DataProfilSeeder::$sampaiTahun = (int) $this->option('sampai');

    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

    $this->newLine();
    $this->info('Siap demo! Database berisi data sampai tahun ' . $this->option('sampai') . '.');
    $this->line('Upload contoh-excel/profil-kesehatan-' . ($this->option('sampai') + 1) . '.xlsx lewat Admin → Data Kesehatan → Import Excel.');
})->purpose('Siapkan database untuk demo upload data tahun berikutnya');
