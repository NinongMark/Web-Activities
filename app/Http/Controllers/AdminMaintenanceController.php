<?php

namespace App\Http\Controllers;

use App\Models\BackupMonitoring;
use App\Models\Order;
use App\Models\ScheduledTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AdminMaintenanceController extends Controller
{
    public function cleanupData(Request $request): RedirectResponse
    {
        $commands = [
            'order:cleanup-pending',
            'session:cleanup',
            'backup:clean',
            'log:rotate',
        ];

        $results = [];
        foreach ($commands as $command) {
            try {
                $exitCode = Artisan::call($command);
                $results[] = sprintf('%s: %s', $command, $exitCode === 0 ? 'success' : 'failed');
            } catch (\Throwable $th) {
                $results[] = sprintf('%s: error - %s', $command, $th->getMessage());
            }
        }

        return redirect()->back()
            ->with('success', 'Maintenance cleanup tasks executed.')
            ->with('maintenance_result', implode(' | ', $results));
    }

    public function generateReport(Request $request): StreamedResponse
    {

        $reportDate = now()->subDay();
        $orders = Order::whereDate('created_at', $reportDate->toDateString())
            ->with('orderItems.book')
            ->get();

        $filename = 'daily_report_'.$reportDate->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Report Date',
                now()->toDateTimeString(),
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Order ID', 'User ID', 'Status', 'Total Amount', 'Created At', 'Book Title', 'Quantity', 'Unit Price']);

            foreach ($orders as $order) {
                foreach ($order->orderItems as $item) {
                    fputcsv($handle, [
                        $order->id,
                        $order->user_id,
                        $order->status,
                        number_format($order->total_amount, 2),
                        $order->created_at?->toDateTimeString(),
                        $item->book?->title,
                        $item->quantity,
                        number_format($item->unit_price, 2),
                    ]);
                }

                if ($order->orderItems->isEmpty()) {
                    fputcsv($handle, [
                        $order->id,
                        $order->user_id,
                        $order->status,
                        number_format($order->total_amount, 2),
                        $order->created_at?->toDateTimeString(),
                        '',
                        '',
                        '',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function healthCheck(Request $request): RedirectResponse
    {
        $health = [
            'database' => 'unknown',
            'storage' => 'unknown',
            'queue' => 'unknown',
            'backup' => 'unknown',
        ];

        try {
            DB::connection()->getPdo();
            $health['database'] = 'ok';
        } catch (\Throwable $th) {
            $health['database'] = 'failed: '.$th->getMessage();
        }

        try {
            Storage::disk('local')->exists('');
            $health['storage'] = 'ok';
        } catch (\Throwable $th) {
            $health['storage'] = 'failed: '.$th->getMessage();
        }

        try {
            if (config('queue.default') === 'database' && Schema::hasTable('jobs')) {
                $health['queue'] = DB::table('jobs')->count() >= 0 ? 'ok' : 'unknown';
            } else {
                $health['queue'] = 'ok';
            }
        } catch (\Throwable $th) {
            $health['queue'] = 'failed: '.$th->getMessage();
        }

        try {
            $latestBackup = BackupMonitoring::latest('started_at')->first();
            $health['backup'] = $latestBackup ? $latestBackup->status : 'no backups run';
        } catch (\Throwable $th) {
            $health['backup'] = 'failed: '.$th->getMessage();
        }

        return redirect()->back()
            ->with('success', 'System health check completed.')
            ->with('health_status', $health);
    }
}
