<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateDailyReportCommand extends Command
{
    protected $signature = 'report:generate-daily';
    protected $description = 'Generate a daily sales report and store it in reports directory.';

    public function handle(): int
    {
        $today = now()->subDay();
        $orders = Order::whereDate('created_at', $today->toDateString())->get();

        $report = [
            'date' => $today->toDateString(),
            'order_count' => $orders->count(),
            'revenue_total' => $orders->sum('total_amount'),
            'status_breakdown' => $orders->groupBy('status')->map->count()->toArray(),
        ];

        $path = 'reports/daily/report_'.$today->format('Ymd').'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT));

        $this->info('Daily report generated: '.$path);

        return self::SUCCESS;
    }
}
