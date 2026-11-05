<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_kesehatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indikator_id')->constrained()->cascadeOnDelete();
            // Kosong (null) untuk indikator tingkat kota, misalnya anggaran atau jumlah apotek
            $table->foreignId('puskesmas_id')->nullable()->constrained('puskesmas')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('nilai', 20, 2);
            $table->timestamps();

            $table->unique(['indikator_id', 'puskesmas_id', 'tahun']);
            $table->index('tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_kesehatans');
    }
};
