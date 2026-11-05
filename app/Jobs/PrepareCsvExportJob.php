<?php

namespace App\Jobs;

use Filament\Actions\Exports\Jobs\PrepareCsvExport;

/**
 * Job persiapan ekspor bawaan Filament, tetapi bagian penulisan file memakai
 * ExportCsvJob (yang tidak mengganti sesi, lihat TanpaGantiSesi).
 * Dipasang lewat ->job() pada ExportAction.
 */
class PrepareCsvExportJob extends PrepareCsvExport
{
    public function getExportCsvJob(): string
    {
        return ExportCsvJob::class;
    }
}
