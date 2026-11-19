<?php

namespace App\Filament\Resources\DataKesehatanResource\Pages;

use App\Filament\Exports\DataKesehatanExporter;
use App\Filament\Imports\DataKesehatanImporter;
use App\Filament\Resources\DataKesehatanResource;
use Filament\Actions;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ManageRecords;

class ManageDataKesehatans extends ManageRecords
{
    protected static string $resource = DataKesehatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Hanya menerima file Microsoft Excel (.xlsx): template 4 kolom atau spreadsheet asli Tableau Dinkes
            \App\Filament\Actions\ImportExcelAction::make()
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->importer(DataKesehatanImporter::class)
                ->job(\App\Jobs\ImportCsvJob::class),
            Actions\ExportAction::make()
                ->label('Ekspor')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->exporter(DataKesehatanExporter::class)
                ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                ->job(\App\Jobs\PrepareCsvExportJob::class),
            Actions\CreateAction::make()->label('Tambah Data'),
        ];
    }
}
