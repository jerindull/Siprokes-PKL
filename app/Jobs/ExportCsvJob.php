<?php

namespace App\Jobs;

use Filament\Actions\Exports\Jobs\ExportCsv;

class ExportCsvJob extends ExportCsv
{
    use TanpaGantiSesi;
}
