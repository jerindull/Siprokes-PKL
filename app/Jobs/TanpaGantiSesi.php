<?php

namespace App\Jobs;

use Illuminate\Support\Facades\Auth;

/**
 * Job import/ekspor Filament memanggil auth()->login(), yang mengganti ID sesi.
 * Karena antrean kita "sync" (langsung jalan di request yang sama, tanpa queue worker),
 * pergantian sesi itu membuat request lain yang sedang berjalan (misalnya polling notifikasi)
 * gagal dengan "419 Page Expired".
 *
 * Trait ini menjalankan job memakai guard "tanpa_sesi" (tidak menyentuh sesi),
 * lalu mengembalikan guard semula setelah selesai.
 */
trait TanpaGantiSesi
{
    public function handle(): void
    {
        if (app()->runningInConsole()) {
            parent::handle(); // dijalankan oleh queue worker: perilaku bawaan aman

            return;
        }

        $guardAsli = Auth::getDefaultDriver();
        Auth::shouldUse('tanpa_sesi');

        try {
            parent::handle();
        } finally {
            Auth::shouldUse($guardAsli);
        }
    }
}
