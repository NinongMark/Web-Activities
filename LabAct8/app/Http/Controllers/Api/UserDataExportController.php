<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserDataExportController extends Controller
{
    public function export(Request $request)
    {
        $user = Auth::user();
        $personalData = [
            'name' => $user->name,
            'email' => $user->email,
            'createdAt' => $user->created_at?->toDateTimeString(),
            'roles' => [$user->role],
            'orders' => $user->orders()->with('orderItems.book')->get()->map(function ($order) {
                return [
                    'id' => $order->id,
                    'status' => $order->status,
                    'totalAmount' => $order->total_amount,
                    'createdAt' => $order->created_at?->toDateTimeString(),
                    'items' => $order->orderItems->map(fn($item) => [
                        'bookTitle' => $item->book?->title,
                        'quantity' => $item->quantity,
                        'unitPrice' => $item->unit_price,
                    ]),
                ];
            }),
        ];

        return response()->json([
            'message' => 'GDPR data export generated',
            'data' => $personalData,
        ]);
    }
}
