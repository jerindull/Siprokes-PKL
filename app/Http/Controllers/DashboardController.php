<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $daftarTahun = DataKesehatan::daftarTahun();
        $tahun = (int) $request->input('tahun', $daftarTahun[0] ?? now()->year);
        $tahunLalu = $tahun - 1;

        $menu = $request->input('menu', array_key_first(Indikator::MENU));
        if (! array_key_exists($menu, Indikator::MENU)) {
            $menu = array_key_first(Indikator::MENU);
        }

        $indikators = Indikator::where('menu', $menu)->orderBy('urutan')->get();

        // Total per indikator untuk tahun ini dan tahun lalu (dijumlah dari semua puskesmas)
        $total = fn (int $t) => DataKesehatan::where('tahun', $t)
            ->whereIn('indikator_id', $indikators->pluck('id'))
            ->selectRaw('indikator_id, SUM(nilai) as total, COUNT(*) as jumlah')
            ->groupBy('indikator_id')
            ->get()
            ->keyBy('indikator_id');
        $totalIni = $total($tahun);
        $totalLalu = $total($tahunLalu);

        // Kelompokkan per sub menu: setiap kelompok punya kartu angka + data grafik
        $kelompok = $indikators->groupBy('sub_menu')->map(function ($items, $subMenu) use ($totalIni, $totalLalu) {
            $kartu = $items->map(fn (Indikator $i) => [
                'nama' => $i->nama,
                'satuan' => $i->satuan,
                'nilai' => isset($totalIni[$i->id]) ? (float) $totalIni[$i->id]->total : null,
                'lalu' => isset($totalLalu[$i->id]) ? (float) $totalLalu[$i->id]->total : null,
            ])->values();

            $satuan = $items->pluck('satuan')->unique();
            $bisaDijumlah = $satuan->count() === 1 && in_array($satuan->first(), Indikator::SATUAN_BISA_DIJUMLAH) && $items->count() > 1;

            return [
                'nama' => $subMenu,
                'tingkat' => $items->first()->tingkat,
                'satuan' => $satuan->first(),
                'kartu' => $kartu,
                // Kartu "Total ..." untuk kelompok yang angkanya bisa dijumlah (fasilitas, anggaran, peserta)
                'total' => $bisaDijumlah ? [
                    'nilai' => $kartu->contains(fn ($k) => $k['nilai'] !== null) ? $kartu->sum('nilai') : null,
                    // Kategori yang kosong di tahun lalu dihitung 0; kalau semuanya kosong, tidak ada pembanding
                    'lalu' => $kartu->contains(fn ($k) => $k['lalu'] !== null) ? $kartu->sum('lalu') : null,
                ] : null,
            ];
        })->values();

        // Grafik per puskesmas untuk satu indikator pilihan (khusus indikator tingkat puskesmas)
        $indikatorPuskesmas = $indikators->where('tingkat', 'puskesmas')->values();
        $pilihan = $indikatorPuskesmas->firstWhere('id', (int) $request->input('indikator'))
            ?? $indikatorPuskesmas->first();
        $perPuskesmas = null;

        if ($pilihan) {
            $nilai = fn (int $t) => DataKesehatan::where('indikator_id', $pilihan->id)->where('tahun', $t)
                ->pluck('nilai', 'puskesmas_id');
            $ini = $nilai($tahun);
            $lalu = $nilai($tahunLalu);

            $baris = Puskesmas::orderBy('nama')->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'puskesmas' => $p->nama,
                    'kecamatan' => $p->kecamatan,
                    'ini' => isset($ini[$p->id]) ? (float) $ini[$p->id] : null,
                    'lalu' => isset($lalu[$p->id]) ? (float) $lalu[$p->id] : null,
                ])
                ->sortByDesc('ini')
                ->values();

            $perPuskesmas = ['indikator' => $pilihan, 'baris' => $baris];
        }

        return view('dashboard', [
            'daftarTahun' => $daftarTahun,
            'tahun' => $tahun,
            'tahunLalu' => $tahunLalu,
            'menu' => $menu,
            'kelompok' => $kelompok,
            'indikatorPuskesmas' => $indikatorPuskesmas,
            'perPuskesmas' => $perPuskesmas,
            'diperbarui' => DataKesehatan::max('updated_at'),
        ]);
    }
}
