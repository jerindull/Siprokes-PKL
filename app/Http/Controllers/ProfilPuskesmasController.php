<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Illuminate\Http\Request;

/** Profil satu puskesmas: semua indikator per puskesmas dari seluruh menu dalam satu halaman. */
class ProfilPuskesmasController extends Controller
{
    /** Daftar puskesmas, dikelompokkan per kecamatan. */
    public function index(Request $request)
    {
        $daftarTahun = DataKesehatan::daftarTahun();

        return view('puskesmas.index', [
            'daftarTahun' => $daftarTahun,
            'tahun' => (int) $request->input('tahun', $daftarTahun[0] ?? now()->year),
            'perKecamatan' => Puskesmas::orderBy('kecamatan')->orderBy('nama')->get()->groupBy('kecamatan'),
        ]);
    }

    public function show(Request $request, Puskesmas $puskesmas)
    {
        $daftarTahun = DataKesehatan::daftarTahun();
        $tahun = (int) $request->input('tahun', $daftarTahun[0] ?? now()->year);
        $tahunLalu = $tahun - 1;

        $urutMenu = array_flip(array_keys(Indikator::MENU));
        $indikators = Indikator::where('tingkat', 'puskesmas')->orderBy('urutan')->get()
            ->sortBy(fn ($i) => [$urutMenu[$i->menu] ?? 99, $i->urutan])
            ->values();

        // Semua nilai per puskesmas tahun ini dan tahun lalu: [indikator_id][tahun][puskesmas_id] = nilai
        $nilai = [];
        DataKesehatan::whereIn('tahun', [$tahun, $tahunLalu])
            ->whereNotNull('puskesmas_id')
            ->whereIn('indikator_id', $indikators->pluck('id'))
            ->get(['indikator_id', 'puskesmas_id', 'tahun', 'nilai'])
            ->each(function ($d) use (&$nilai) {
                $nilai[$d->indikator_id][$d->tahun][$d->puskesmas_id] = (float) $d->nilai;
            });

        $baris = $indikators->map(function (Indikator $i) use ($nilai, $tahun, $tahunLalu, $puskesmas) {
            $semua = $nilai[$i->id][$tahun] ?? [];
            $ini = $semua[$puskesmas->id] ?? null;
            $peringkat = null;
            if ($ini !== null) {
                // Urutan dari nilai tertinggi; nilai yang sama mendapat urutan yang sama
                $peringkat = 1 + count(array_filter($semua, fn ($v) => $v > $ini));
            }

            return [
                'id' => $i->id,
                'menu' => $i->menu,
                'kelompok' => $i->sub_menu,
                'nama' => $i->nama,
                'satuan' => $i->satuan,
                'ini' => $ini,
                'lalu' => $nilai[$i->id][$tahunLalu][$puskesmas->id] ?? null,
                'peringkat' => $peringkat,
                'jumlah' => count($semua),
                'rata' => $semua ? array_sum($semua) / count($semua) : null,
                'maks' => $semua ? max($semua) : null,
                'min' => $semua ? min($semua) : null,
            ];
        });

        // Indikator yang nilainya paling tinggi / paling rendah dibanding puskesmas lain
        $bisaDibandingkan = $baris->filter(fn ($b) => $b['ini'] !== null && $b['jumlah'] >= 10 && $b['maks'] > $b['min']);
        $tertinggi = $bisaDibandingkan->filter(fn ($b) => $b['peringkat'] === 1 && $b['ini'] > 0)->values();
        $terendah = $bisaDibandingkan->filter(fn ($b) => $b['ini'] == $b['min'])->values();

        $adaData = $baris->filter(fn ($b) => $b['ini'] !== null);

        return view('puskesmas.show', [
            'daftarTahun' => $daftarTahun,
            'tahun' => $tahun,
            'tahunLalu' => $tahunLalu,
            'puskesmas' => $puskesmas,
            'semuaPuskesmas' => Puskesmas::orderBy('nama')->get(['id', 'nama']),
            'jumlahPuskesmas' => Puskesmas::count(),
            'perMenu' => $baris->groupBy('menu')->map(fn ($b) => $b->groupBy('kelompok')),
            'ringkasan' => [
                'indikator' => $adaData->count(),
                'naik' => $adaData->filter(fn ($b) => $b['lalu'] !== null && $b['ini'] > $b['lalu'])->count(),
                'turun' => $adaData->filter(fn ($b) => $b['lalu'] !== null && $b['ini'] < $b['lalu'])->count(),
                'tetap' => $adaData->filter(fn ($b) => $b['lalu'] !== null && $b['ini'] == $b['lalu'])->count(),
            ],
            'tertinggi' => $tertinggi,
            'terendah' => $terendah,
        ]);
    }
}
