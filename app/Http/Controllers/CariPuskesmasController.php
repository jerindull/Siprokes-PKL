<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\Puskesmas;
use Illuminate\Http\Request;

/**
 * Halaman publik "Cari Puskesmas":
 * - cari puskesmas berdasarkan nama / kecamatan / alamat, lalu buka rute di Google Maps
 * - cari puskesmas terdekat dari lokasi pengguna (dihitung di browser, lihat view);
 *   kalau GPS tidak bisa dipakai, pengunjung memilih kecamatannya sebagai titik awal
 *
 * Pencarian juga dikerjakan di server (?q=...) supaya halaman tetap berfungsi
 * walaupun JavaScript mati. Kalau JavaScript aktif, daftar disaring langsung saat mengetik.
 */
class CariPuskesmasController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $hanya24Jam = $request->boolean('24jam');

        $puskesmas = Puskesmas::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('kecamatan', 'like', "%{$q}%")
                        ->orWhere('alamat', 'like', "%{$q}%");
                });
            })
            ->when($hanya24Jam, fn ($query) => $query->where('layanan_24_jam', true))
            ->orderByDesc('layanan_24_jam')
            ->orderBy('nama')
            ->get();

        return view('cari-puskesmas', [
            'daftarTahun' => DataKesehatan::daftarTahun(), // dipakai kaki halaman layouts.publik
            'puskesmas' => $puskesmas,
            'q' => $q,
            'hanya24Jam' => $hanya24Jam,
            'jumlahSemua' => Puskesmas::count(),
            'jumlah24Jam' => Puskesmas::where('layanan_24_jam', true)->count(),
            'pusatKecamatan' => Puskesmas::PUSAT_KECAMATAN,
        ]);
    }
}
