<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Dashboard publik (tanpa login). Panel admin ada di /admin (diatur oleh Filament).
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
