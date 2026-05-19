<?php

namespace App\Jobs;

use App\Exports\BookExport;
use App\Models\AuditLog;
use App\Models\ExportLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Queues\Exportable;
use Maatwebsite\Excel\Writer\Type;
use Throwable;

class ExportBooksJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected int $exportLogId,
        protected array $filters = [],
        protected ?array $columns = null,
        protected string $format = 'xlsx'
    ) {
    }

    public function handle(): void
    {
        $log = ExportLog::find($this->exportLogId);
        if (! $log) {
            return;
        }

        $log->update([
            'status' => 'processing',
            'started_at' => now(),
            'progress' => 0,
        ]);

        $disk = Storage::disk('local');
        $exportPath = 'exports/books/export_'.$log->id.'.'.$this->format;

        try {
            $export = new BookExport($this->filters, $this->columns);
            $rowsExported = $export->query()->count();

            Excel::store(
                $export,
                $exportPath,
                $this->format
            );

            $log->update([
                'status' => 'completed',
                'completed_at' => now(),
                'progress' => 100,
                'download_path' => $exportPath,
                'rows_exported' => $rowsExported,
            ]);

            AuditLog::log(
                null,
                'export_completed',
                ExportLog::class,
                $log->id,
                null,
                [
                    'format' => $this->format,
                    'download_path' => $exportPath,
                    'rows_exported' => $rowsExported,
                ]
            );
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'completed_at' => now(),
                'progress' => 100,
            ]);

            \Log::error('Book export failed', [
                'export_log_id' => $log->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}

