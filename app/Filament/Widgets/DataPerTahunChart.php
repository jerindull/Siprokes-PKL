<?php

namespace App\Filament\Widgets;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Filament\Widgets\ChartWidget;

/** Persentase kelengkapan data per menu untuk setiap tahun: membantu admin melihat data yang belum diupload. */
class DataPerTahunChart extends ChartWidget
{
    protected static ?string $heading = 'Kelengkapan Data per Menu (%)';

    protected static ?string $description = '100% berarti semua indikator sudah terisi untuk seluruh puskesmas pada tahun tersebut.';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $tahun = array_reverse(DataKesehatan::daftarTahun());
        $jmlPuskesmas = Puskesmas::count();
        $warna = [
            'gambaran_umum' => '#64748b', 'kesehatan_anak' => '#dc2626', 'kesehatan_ibu' => '#db2777',
            'usia_produktif_lanjut' => '#f59e0b', 'pengendalian_penyakit' => '#7c3aed', 'kesehatan_lingkungan' => '#0d9488',
            'sarana_kesehatan' => '#2563eb', 'sdm_kesehatan' => '#0891b2', 'pembiayaan_kesehatan' => '#16a34a',
        ];

        $datasets = [];
        foreach (Indikator::MENU as $menu => $label) {
            $indikator = Indikator::where('menu', $menu)->get();
            $target = $indikator->sum(fn (Indikator $i) => $i->isPerPuskesmas() ? $jmlPuskesmas : 1);

            $datasets[] = [
                'label' => $label,
                'data' => array_map(function ($t) use ($indikator, $target) {
                    if ($target === 0) {
                        return 0;
                    }
                    $terisi = DataKesehatan::where('tahun', $t)->whereIn('indikator_id', $indikator->pluck('id'))->count();

                    return round(min(100, $terisi / $target * 100), 1);
                }, $tahun),
                'backgroundColor' => $warna[$menu] ?? '#64748b',
                'borderRadius' => 4,
            ];
        }

        return ['datasets' => $datasets, 'labels' => $tahun];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['min' => 0, 'max' => 100]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
