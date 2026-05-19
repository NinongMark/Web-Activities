<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminAuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $logs = $query->orderByDesc('created_at')->paginate(20);
        $users = User::orderBy('name')->get();

        return view('admin.audit-logs', compact('logs', 'users'));
    }

    public function export(Request $request)
    {
        $query = AuditLog::query();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

        $results = $query->orderByDesc('created_at')->get();

        $csv = collect($results)->map(function ($log) {
            return [
                'id' => $log->id,
                'user' => $log->user?->name,
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'created_at' => $log->created_at?->toDateTimeString(),
                'metadata' => json_encode($log->metadata),
            ];
        });

        $filename = 'audit_logs_'.now()->format('Ymd_His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $content = "id,user,action,entity_type,entity_id,created_at,metadata\n";
        foreach ($csv as $row) {
            $content .= implode(',', array_map(fn($value) => '"'.str_replace('"', '""', (string) $value).'"', $row))."\n";
        }

        return response($content, 200, $headers);
    }
}
