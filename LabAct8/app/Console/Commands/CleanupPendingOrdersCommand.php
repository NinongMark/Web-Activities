<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupPendingOrdersCommand extends Command
{
    protected $signature = 'order:cleanup-pending';
    protected $description = 'Cancel pending orders older than 24 hours and restore stock levels.';

    public function handle(): int
    {
        $cutoff = now()->subHours(24);
        $orders = Order::where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->with('orderItems.book')
            ->get();

        $count = 0;

        DB::transaction(function () use ($orders, &$count) {
            foreach ($orders as $order) {
                foreach ($order->orderItems as $item) {
                    $item->book->increment('stock_quantity', $item->quantity);
                }
                $order->update(['status' => 'cancelled']);
                $count++;
            }
        });

        $this->info("Cancelled {$count} pending orders.");

        return self::SUCCESS;
    }
}
