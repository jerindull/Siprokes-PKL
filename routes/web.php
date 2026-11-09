<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfilPuskesmasController;
use Illuminate\Support\Facades\Route;

// Dashboard publik (tanpa login). Panel admin ada di /admin (diatur oleh Filament).
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Profil per puskesmas: semua indikator satu puskesmas dari seluruh menu
Route::get('/puskesmas', [ProfilPuskesmasController::class, 'index'])->name('puskesmas.index');
Route::get('/puskesmas/{puskesmas}', [ProfilPuskesmasController::class, 'show'])->name('puskesmas.show');
