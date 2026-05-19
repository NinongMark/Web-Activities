<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionCleanupCommand extends Command
{
    protected $signature = 'session:cleanup';
    protected $description = 'Clear expired session records from the database.';

    public function handle(): int
    {
        if (! Schema::hasTable('sessions')) {
            $this->warn('No sessions table found. Nothing to clean.');
            return self::SUCCESS;
        }

        $deleted = DB::table('sessions')
            ->where('last_activity', '<', now()->subDays(1)->getTimestamp())
            ->delete();

        $this->info("Cleaned {$deleted} expired sessions.");

        return self::SUCCESS;
    }
}
