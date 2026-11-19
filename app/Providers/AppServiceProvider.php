<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Upload file dengan nama panjang (spreadsheet Tableau) tetap bisa disimpan; lihat UnggahFileLivewire
        $this->app->bind(\Livewire\Features\SupportFileUploads\FileUploadController::class, \App\Http\Controllers\UnggahFileLivewire::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Guard tanpa sesi untuk job import/ekspor (lihat app/Jobs/TanpaGantiSesi.php)
        Auth::viaRequest('tanpa-sesi', fn () => null);
    }
}
