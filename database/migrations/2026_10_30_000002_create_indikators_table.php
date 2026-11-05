<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikators', function (Blueprint $table) {
            $table->id();
            // Tab menu dashboard, lihat Indikator::MENU (kesehatan_anak, kesehatan_ibu, ...)
            $table->string('menu');
            // Pengelompokan di dalam menu, misalnya "Kesehatan Anak" atau "Alokasi Anggaran"
            $table->string('sub_menu');
            $table->string('nama')->unique();
            $table->string('satuan')->default('orang');
            // "puskesmas" = data diisi per puskesmas, "kota" = satu angka untuk seluruh kota
            $table->string('tingkat')->default('puskesmas');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikators');
    }
};
