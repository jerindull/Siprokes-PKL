<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data lokasi puskesmas untuk fitur "Cari Puskesmas":
 * alamat, titik koordinat (untuk jarak & rute Google Maps), telepon,
 * dan status layanan (rawat inap / 24 jam) untuk keadaan darurat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('puskesmas', function (Blueprint $table) {
            $table->string('alamat')->nullable()->after('kecamatan');
            $table->decimal('latitude', 10, 7)->nullable()->after('alamat');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('telepon', 30)->nullable()->after('longitude');
            $table->boolean('rawat_inap')->default(false)->after('telepon');
            $table->boolean('layanan_24_jam')->default(false)->after('rawat_inap');
        });
    }

    public function down(): void
    {
        Schema::table('puskesmas', function (Blueprint $table) {
            $table->dropColumn(['alamat', 'latitude', 'longitude', 'telepon', 'rawat_inap', 'layanan_24_jam']);
        });
    }
};
