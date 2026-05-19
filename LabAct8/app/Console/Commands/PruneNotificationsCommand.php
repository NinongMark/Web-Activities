<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneNotificationsCommand extends Command
{
    protected $signature = 'notification:prune';
    protected $description = 'Delete notification records older than 90 days.';

    public function handle(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('notifications')) {
            $this->warn('Notifications table does not exist. Skipping.');
            return self::SUCCESS;
        }

        $deleted = DB::table('notifications')
            ->where('created_at', '<', now()->subDays(90))
            ->delete();

        $this->info("Deleted {$deleted} old notifications.");

        return self::SUCCESS;
    }
}
