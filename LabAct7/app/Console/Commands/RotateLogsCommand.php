<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RotateLogsCommand extends Command
{
    protected $signature = 'log:rotate';
    protected $description = 'Archive and compress old application logs.';

    public function handle(): int
    {
        $storage = Storage::disk('local');
        $logPath = storage_path('logs');
        $archiveBase = storage_path('logs/archive');
        app(Filesystem::class)->ensureDirectoryExists($archiveBase);

        $files = glob($logPath.'/*.log');
        $rotated = 0;

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }

            if (filemtime($file) >= now()->subDays(30)->getTimestamp()) {
                continue;
            }

            $archiveName = $archiveBase.'/log_'.basename($file, '.log').'_'.date('Ymd').'.zip';
            $zip = new ZipArchive();
            if ($zip->open($archiveName, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $this->error('Failed to create archive for '.$file);
                continue;
            }

            $zip->addFile($file, basename($file));
            $zip->close();
            unlink($file);
            $rotated++;
        }

        $this->info("Archived {$rotated} log files.");

        return self::SUCCESS;
    }
}
