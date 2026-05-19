<?php

namespace App\Http\Controllers;

use App\Jobs\ExportBooksJob;
use App\Jobs\ImportBooksChunkJob;
use App\Models\AuditLog;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Http\Requests\StoreBookExportRequest;
use App\Http\Requests\StoreBookImportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminBookImportExportController extends Controller
{
    public function importForm()
    {
        return view('admin.book-import');
    }

    public function import(StoreBookImportRequest $request)
    {
        $user = $request->user();
        $file = $request->file('import_file');
        $duplicateMode = $request->input('duplicate_mode', 'skip');

        $path = $file->storeAs(
            'imports/books',
            $user->id.'-'.Str::uuid().'.'.$file->getClientOriginalExtension(),
            'local'
        );

        $log = ImportLog::create([
            'user_id' => $user->id,
            'filename' => $file->getClientOriginalName(),
            'format' => $file->getClientOriginalExtension(),
            'rows_processed' => 0,
            'rows_failed' => 0,
            'status' => 'queued',
            'progress' => 0,
            'failure_report_path' => null,
            'duplicate_mode' => $duplicateMode,
        ]);

        AuditLog::log(
            $user,
            'import_queued',
            ImportLog::class,
            $log->id,
            null,
            ['filename' => $log->filename, 'duplicate_mode' => $duplicateMode]
        );

        ImportBooksChunkJob::dispatch($log->id, $path, $duplicateMode)->onQueue('imports');

        return redirect()->route('admin.book-import.index')
            ->with('success', 'Import queued.');
    }

    public function exportForm()
    {
        return view('admin.book-export');
    }

    public function export(StoreBookExportRequest $request)
    {
        $user = $request->user();

        $format = $request->input('format', 'xlsx');

        $filters = [
            'category_id' => $request->input('category_id'),
            'price_min' => $request->input('price_min'),
            'price_max' => $request->input('price_max'),
            'stock_status' => $request->input('stock_status'),
        ];

        $columns = $request->input('columns');

        $log = ExportLog::create([
            'user_id' => $user->id,
            'format' => $format,
            'filename' => 'books_export_'.now()->format('Ymd_His'),
            'filters' => array_filter($filters, fn ($v) => ! is_null($v) && $v !== ''),
            'status' => 'queued',
            'progress' => 0,
            'download_path' => null,
            'rows_exported' => 0,
            'columns' => $columns,
        ]);

        AuditLog::log(
            $user,
            'export_queued',
            ExportLog::class,
            $log->id,
            null,
            ['filename' => $log->filename, 'format' => $format, 'filters' => $log->filters]
        );

        ExportBooksJob::dispatch(
            $log->id,
            $log->filters ?? [],
            $columns,
            $format
        )->onQueue('exports');

        return redirect()->route('admin.book-export.index')
            ->with('success', 'Export queued.');
    }

    public function importLogs()
    {
        $imports = ImportLog::with('user')->orderByDesc('created_at')->paginate(20);
        return view('admin.book-import-logs', compact('imports'));
    }

    public function exportLogs()
    {
        $exports = ExportLog::with('user')->orderByDesc('created_at')->paginate(20);
        return view('admin.book-export-logs', compact('exports'));
    }

    public function downloadTemplate(): \Illuminate\Http\Response
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="book_import_template.csv"',
        ];

        $columns = ['ISBN', 'Title', 'Author', 'Price', 'Stock', 'Category', 'Description'];
        $content = implode(',', $columns)."\n";

        return response($content, 200, $headers);
    }

    public function downloadExport(ExportLog $exportLog)
    {
        if (! $exportLog->download_path || $exportLog->status !== 'completed') {
            abort(404);
        }

        $extension = $exportLog->format ?: 'xlsx';

        return Storage::disk('local')->download(
            $exportLog->download_path,
            $exportLog->filename.'.'.$extension
        );
    }
}

