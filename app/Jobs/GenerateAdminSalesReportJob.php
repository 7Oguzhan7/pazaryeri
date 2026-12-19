<?php

namespace App\Jobs;

use App\Actions\Admin\ExportOrdersCsvAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateAdminSalesReportJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $requestedByUserId,
        public readonly ?string $statusFilter = null,
        public readonly ?string $fileName = null,
    ) {}

    public function handle(ExportOrdersCsvAction $exporter): string
    {
        $csvContent = $exporter->handle($this->statusFilter);
        $targetFile = $this->fileName ?? sprintf(
            'reports/satis-raporu-%s-u%d.csv',
            now()->format('Ymd-His'),
            $this->requestedByUserId,
        );

        Storage::disk('local')->put($targetFile, $csvContent);

        return $targetFile;
    }
}
