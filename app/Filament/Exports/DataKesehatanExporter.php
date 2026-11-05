<?php

namespace App\Filament\Exports;

use App\Models\DataKesehatan;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

/** Ekspor data ke Excel (.xlsx) / CSV. File CSV hasil ekspor dapat langsung diimpor kembali. */
class DataKesehatanExporter extends Exporter
{
    protected static ?string $model = DataKesehatan::class;

    public static function getColumns(): array
    {
        return [
            // Kolom indikator dikelompokkan oleh Filament, jadi ditulis berurutan di depan
            ExportColumn::make('indikator.nama')->label('indikator'),
            ExportColumn::make('indikator.sub_menu')->label('sub_menu'),
            ExportColumn::make('indikator.satuan')->label('satuan'),
            ExportColumn::make('puskesmas.nama')->label('puskesmas'),
            ExportColumn::make('tahun')->label('tahun'),
            ExportColumn::make('nilai')->label('nilai'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return 'Ekspor selesai: ' . number_format($export->successful_rows, 0, ',', '.') . ' baris siap diunduh.';
    }
}
