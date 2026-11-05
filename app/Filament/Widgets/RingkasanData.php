<?php

namespace App\Filament\Widgets;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanData extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $tahun = DataKesehatan::max('tahun');
        $jmlPuskesmas = Puskesmas::count();

        // Data yang seharusnya ada untuk tahun terbaru
        $target = Indikator::where('tingkat', 'puskesmas')->count() * $jmlPuskesmas
            + Indikator::where('tingkat', 'kota')->count();
        $terisi = $tahun ? DataKesehatan::where('tahun', $tahun)->count() : 0;
        $persen = $target > 0 ? min(100, round($terisi / $target * 100, 1)) : 0;

        $lahir = fn (int $t) => DataKesehatan::where('tahun', $t)
            ->whereHas('indikator', fn ($q) => $q->where('nama', 'Lahir Hidup'))
            ->sum('nilai');

        return [
            Stat::make('Kelengkapan Data ' . ($tahun ?? '-'), str_replace('.', ',', (string) $persen) . '%')
                ->description(number_format($terisi, 0, ',', '.') . ' dari ' . number_format($target, 0, ',', '.') . ' data terisi')
                ->descriptionIcon($persen >= 100 ? 'heroicon-m-check-circle' : 'heroicon-m-exclamation-triangle')
                ->color($persen >= 100 ? 'success' : 'warning'),
            Stat::make('Lahir Hidup ' . ($tahun ?? '-'), $tahun ? number_format($lahir($tahun), 0, ',', '.') : '-')
                ->description($tahun ? 'Tahun ' . ($tahun - 1) . ': ' . number_format($lahir($tahun - 1), 0, ',', '.') : '')
                ->descriptionIcon('heroicon-m-heart')
                ->color('danger'),
            Stat::make('Puskesmas', $jmlPuskesmas)
                ->description(Indikator::count() . ' indikator terdaftar')
                ->descriptionIcon('heroicon-m-building-office-2'),
        ];
    }
}
