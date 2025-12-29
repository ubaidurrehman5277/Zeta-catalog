<?php

namespace App\Http\Controllers\Admin\ProductImages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Region;
use App\Models\Store;
use App\Models\ImportHistory;
use App\Jobs\ProcessImageCsvImport;
use App\Jobs\ProcessFtpImageImport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;

class ImageBulkImportController extends Controller
{
    public function index()
    {
        $regions = Region::where('status', true)->get();
        return view('admin.product-images.image-import', compact('regions'));
    }

    public function csvImport(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // 10MB
            'region_id' => 'required|exists:regions,id'
        ]);

        $file = $request->file('csv_file');
        $regionId = $request->region_id;
        $user = auth()->user();
        $username = $user->name;
        $date = Carbon::now()->format('Y-m-d');
        $folder = "imports/images/{$username}/{$date}";
        $timestamp = time();
        $originalName = $file->getClientOriginalName();
        $fileName = $timestamp . '_' . $originalName;
        $filePath = $file->storeAs($folder, $fileName, 'local');

        $history = ImportHistory::create([
            'user_id' => $user->id,
            'region_id' => $regionId,
            'filename' => $fileName,
            'type' => 'image_csv',
            'status' => 0,
        ]);

        // Archive
        $archiveFolder = "archives/{$history->id}";
        $archivedPath = $file->storeAs($archiveFolder, $fileName, 'local');
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch with history ID
        ProcessImageCsvImport::dispatch($filePath, $regionId, $history->id);

        // Updated: Structured session for toast
        return redirect()->back()->with('import_queued', [
            'message' => 'Image CSV import has been queued and will process in the background. You can continue with other tasks. Check history for completion details.',
            'history_id' => $history->id
        ]);
    }

    /**
     * Download sample CSV template for image import.
     */
    public function downloadSample()
    {
        $sampleData = [
            ['sku', 'image_url'],
            ['ABC123', 'https://example.com/image1.jpg,https://example.com/image2.png,https://example.com/image3.webp'], // Multiple URLs (comma-separated)
            ['DEF456', 'https://example.com/single-image.jpg'], // Single URL
        ];
        $csvContent = '';
        foreach ($sampleData as $row) {
            $csvContent .= implode(',', array_map(function($val) { return '"' . str_replace('"', '""', $val) . '"'; }, $row)) . "\n";
        }
        $fileName = 'sample_image_import.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];
        return Response::make($csvContent, 200, $headers);
    }

    public function ftpImportIndex()
    {
        $regions = Region::where('status', true)->get();
        $stores = Store::with('region')->get(); // Assume stores have region
        return view('admin.product-images.ftp-image-import', compact('regions', 'stores'));
    }

    public function ftpImport(Request $request)
    {
        $request->validate(['store_id' => 'required|exists:stores,id']);

        $store = Store::findOrFail($request->store_id);
        $user = auth()->user();

        $history = ImportHistory::create([
            'user_id' => $user->id,
            'region_id' => $store->region_id,
            'filename' => 'ftp_images_' . time() . '.txt', // Dummy for list
            'type' => 'image_ftp',
            'status' => 0,
        ]);

        // Assume Store model has ftp_host, ftp_username, ftp_password, ftp_path fields
        // If not, add them via migration: php artisan make:migration add_ftp_fields_to_stores
        ProcessFtpImageImport::dispatch(
            $store->ftp_host,
            $store->ftp_username,
            $store->ftp_password,
            $store->ftp_path ?? '/images', // Default path if not set
            $store->region_id,
            $history->filename,
            $history->id
        )->onQueue('imports'); // Optional: Use specific queue

        // Use session flash for Toastify trigger
        return back()->with('ftp_queued', [
            'message' => 'FTP Image import has been queued and will process in the background. Check history for completion details.',
            'history_id' => $history->id
        ]);
    }

    // Reuse history methods from BrowserProductImportController
    public function history(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $allowed = [10, 25, 50, 100, 500];
        if (!in_array($perPage, $allowed)) $perPage = 10;
        $histories = ImportHistory::whereIn('type', ['image_csv', 'image_ftp'])
            ->with(['region', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
        return view('admin.history-logs.image-history', compact('histories', 'perPage'));
    }

    public function showHistory($id)
    {
        $history = ImportHistory::with(['region', 'user'])->findOrFail($id);
        if (!in_array($history->type, ['image_csv', 'image_ftp'])) {
            abort(404);
        }
        return view('admin.history-logs.history-show', compact('history')); // Reuse view, add type check
    }

    public function downloadFile(ImportHistory $history)
    {
        // Same as existing
        if (!$history->archived_path || !Storage::disk('local')->exists($history->archived_path)) {
            abort(404);
        }
        return Storage::disk('local')->download($history->archived_path, $history->filename);
    }
}
