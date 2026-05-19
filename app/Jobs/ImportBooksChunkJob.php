<?php

namespace App\Jobs;

use App\Imports\BookImport;
use App\Models\AuditLog;
use App\Models\ImportLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;


class ImportBooksChunkJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected int $importLogId,
        protected string $storagePath,
        protected string $duplicateMode = 'skip'
    ) {
    }

    public function handle(): void
    {
        $log = ImportLog::find($this->importLogId);
        if (! $log) {
            return;
        }

        $log->update([
            'status' => 'processing',
            'started_at' => now(),
            'progress' => 0,
        ]);

        $disk = Storage::disk('local');
        $path = $this->storagePath;

        // Maatwebsite reads from filesystem path
        $fullPath = $disk->path($path);

        try {
            $import = new BookImport($this->duplicateMode, $log->id);
            $import->import($fullPath);

            $log->update([
                'status' => 'completed',
                'completed_at' => now(),
                'progress' => 100,
            ]);

            AuditLog::log(
                null,
                'import_completed',
                ImportLog::class,
                $log->id,
                null,
                ['filename' => $log->filename, 'duplicate_mode' => $this->duplicateMode]
            );

        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'completed_at' => now(),
                'progress' => 100,
                'failure_report_path' => null,
            ]);

            \Log::error('Book import failed', [
                'import_log_id' => $log->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}

