<?php

namespace App\Http\Controllers\Admin\ProductImages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Region;
use App\Models\FtpSource;
use App\Models\ImportHistory;
use App\Services\Import\ImageImportOrchestratorService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Crypt;

class ImageBulkImportController extends Controller
{
    protected $imageOrchestrator;

    public function __construct(ImageImportOrchestratorService $imageOrchestrator)
    {
        $this->imageOrchestrator = $imageOrchestrator;
    }

    /**
     * Show CSV import form
     */
    public function index()
    {
        $regions = Region::where('status', true)->get();

        return view('admin.product-images.image-import', compact('regions'));
    }

    /**
     * Handle CSV file upload
     */
    public function csvImport(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
            'region_id' => 'required|exists:data_regions,id'
        ]);

        try {
            $result = $this->imageOrchestrator->importFromUpload(
                $request->file('csv_file'),
                $request->region_id,
                auth()->id()
            );

            return redirect()->back()->with('import_queued', $result);

        } catch (\Exception $e) {
            Log::error('Image CSV import queuing failed: ' . $e->getMessage(), [
                'file' => $request->file('csv_file')->getClientOriginalName(),
                'region_id' => $request->region_id,
                'user_id' => auth()->id()
            ]);

            return redirect()->back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    /**
     * Download sample CSV template
     */
    public function downloadSample()
    {
        $sampleData = [
            ['sku', 'image_url'],
            ['ABC123', 'https://example.com/image1.jpg,https://example.com/image2.png,https://example.com/image3.webp'],
            ['DEF456', 'https://example.com/single-image.jpg'],
        ];

        $csvContent = '';
        foreach ($sampleData as $row) {
            $csvContent .= implode(',', array_map(function ($val) {
                return '"' . str_replace('"', '""', $val) . '"';
            }, $row)) . "\n";
        }

        $fileName = 'sample_image_import.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        return Response::make($csvContent, 200, $headers);
    }

    /**
     * Show FTP import form – list FTP Sources
     */
    public function ftpImportIndex()
    {
        $regions = Region::where('status', true)->get();

        $ftpSources = FtpSource::with(['region', 'priceStockRegion'])
            ->whereNotNull('region_id')
            ->whereNotNull('price_stock_region_id')
            ->whereNotNull('host')
            ->whereNotNull('username')
            ->whereNotNull('password')
            ->get();

        return view('admin.product-images.ftp-image-import', compact('regions', 'ftpSources'));
    }

    /**
     * Safely decrypt password - handle both encrypted and plain text
     */
    private function decryptPassword($encryptedPassword)
    {
        if (empty($encryptedPassword)) {
            return null;
        }

        try {
            // Try to decrypt
            return Crypt::decryptString($encryptedPassword);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            // If decryption fails, assume it's already plain text
            Log::info('Password appears to be stored as plain text, not encrypted', [
                'password_length' => strlen($encryptedPassword)
            ]);
            return $encryptedPassword;
        }
    }

    /**
     * Handle FTP import – pass only serializable data (IDs and arrays)
     */
    public function ftpImport(Request $request)
    {
        $request->validate([
            'ftp_source_id' => 'required|exists:ftp_sources,id'
        ]);

        try {
            $ftpSource = FtpSource::findOrFail($request->ftp_source_id);

            // Manual validation
            if (empty($ftpSource->host) || empty($ftpSource->username) || empty($ftpSource->password)) {
                return back()->withErrors([
                    'ftp_source_id' => "FTP Source '{$ftpSource->name}' is missing host, username, or password."
                ]);
            }

            if (empty($ftpSource->region_id)) {
                return back()->withErrors([
                    'ftp_source_id' => "FTP Source '{$ftpSource->name}' is not linked to a valid data region."
                ]);
            }

            // Safely decrypt password (handles both encrypted and plain text)
            $password = $this->decryptPassword($ftpSource->password);

            if (empty($password)) {
                return back()->withErrors([
                    'ftp_source_id' => "FTP Source '{$ftpSource->name}' has an invalid password."
                ]);
            }

            // Build FTP config as a plain array (fully serializable)
            $ftpConfig = [
                'host' => $ftpSource->host,
                'port' => $ftpSource->port ?? 21,
                'username' => $ftpSource->username,
                'password' => $password,
                'timeout' => 30,
                'passive' => true,
            ];

            $remotePath = '/'; // Images are in root directory

            Log::info('Starting FTP image import', [
                'ftp_source_id' => $ftpSource->id,
                'ftp_source_name' => $ftpSource->name,
                'host' => $ftpSource->host,
                'username' => $ftpSource->username,
                'region_id' => $ftpSource->region_id,
                'user_id' => auth()->id()
            ]);

            // Pass only serializable data: array and primitive values
            $result = $this->imageOrchestrator->importFromFtp(
                $ftpConfig,
                (int) $ftpSource->region_id,  // Cast to int to ensure it's primitive
                (int) auth()->id(),            // Cast to int to ensure it's primitive
                $remotePath
            );

            return back()->with('ftp_queued', $result);

        } catch (\Exception $e) {
            Log::error('FTP image import failed: ' . $e->getMessage(), [
                'ftp_source_id' => $request->ftp_source_id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return back()->withErrors([
                'message' => 'Failed to queue FTP import: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Display import history
     */
    public function history(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $allowed = [10, 25, 50, 100, 500];

        if (!in_array($perPage, $allowed)) {
            $perPage = 10;
        }

        $histories = ImportHistory::whereIn('type', ['image_csv', 'image_ftp'])
            ->with(['region', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return view('admin.history-logs.image-history', compact('histories', 'perPage'));
    }

    /**
     * Show detailed history
     */
    public function showHistory($id)
    {
        $history = ImportHistory::with(['region', 'user'])->findOrFail($id);

        if (!in_array($history->type, ['image_csv', 'image_ftp'])) {
            abort(404);
        }

        return view('admin.history-logs.history-show', compact('history'));
    }

    /**
     * Download archived file
     */
    public function downloadFile(ImportHistory $history)
    {
        if (!$history->archived_path || !Storage::disk('local')->exists($history->archived_path)) {
            Log::warning('Archived file not found for history ID: ' . $history->id);
            abort(404, 'File not available.');
        }

        return Storage::disk('local')->download($history->archived_path, $history->filename);
    }
}
