<?php

namespace App\Http\Controllers\Admin\ProductsAndStock;

use App\Http\Controllers\Controller;
use App\Models\Region;
use App\Models\Attribute;
use App\Models\Store;
use App\Models\ImportHistory;
use App\Models\PriceStockRegion;
use App\Services\Import\ImportOrchestratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BrowserProductImportController extends Controller
{
    protected $importOrchestrator;

    public function __construct(ImportOrchestratorService $importOrchestrator)
    {
        $this->importOrchestrator = $importOrchestrator;
    }

    /**
     * Show import form
     */
    public function index()
    {
        $regions = Region::where('status', true)->get();
        $attributes = Attribute::all();
        return view('admin.productsandstock.import-export.index', compact('attributes', 'regions'));
    }

    /**
     * AJAX endpoint to fetch stores by region
     */
    public function getStores($regionId)
    {
        try {
            $stores = Store::where('region_id', $regionId)->get(['id', 'name']);
            return response()->json($stores);
        } catch (\Exception $e) {
            Log::error('Failed to fetch stores for region: ' . $e->getMessage(), ['region_id' => $regionId]);
            return response()->json([], 500);
        }
    }

    /**
     * Handle CSV file upload and queue import
     */
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:1048576',
            'region_id' => 'required|exists:data_regions,id'
        ]);

        try {
            $result = $this->importOrchestrator->importFromUpload(
                $request->file('csv_file'),
                $request->region_id,
                auth()->id()
            );

            return redirect()->back()->with('import_queued', $result);

        } catch (\Exception $e) {
            Log::error('Import queuing failed: ' . $e->getMessage(), [
                'file' => $request->file('csv_file')->getClientOriginalName(),
                'region_id' => $request->region_id,
                'user_id' => auth()->id()
            ]);

            return redirect()->back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    /**
     * Show FTP import form
     */
    // public function ftpImportIndex()
    // {
    //     $regions = Region::where('status', true)->get();
    //     $priceStockRegions = PriceStockRegion::where('status', true)->with('ftpSource')->get();

    //     return view('admin.productsandstock.import-export.ftp-import', compact('regions', 'priceStockRegions'));
    // }

    // /**
    //  * Handle FTP import for products
    //  */
    // public function importFromFtp(Request $request)
    // {
    //     $request->validate([
    //         'store_id' => 'required|exists:stores,id',
    //         'import_type' => 'required|in:products'
    //     ]);

    //     try {
    //         $store = Store::findOrFail($request->store_id);

    //         // Validate FTP credentials
    //         if (empty($store->ftp_host) || empty($store->ftp_username) || empty($store->ftp_password)) {
    //             return redirect()->back()->withErrors([
    //                 'store_id' => 'FTP credentials are not configured for store "' . $store->name . '".'
    //             ]);
    //         }

    //         // Build FTP config
    //         $ftpConfig = [
    //             'host' => $store->ftp_host,
    //             'port' => $store->ftp_port ?? 21,
    //             'username' => $store->ftp_username,
    //             'password' => $store->ftp_password,
    //         ];

    //         $remotePath = $store->ftp_file_path ?? '/products.xlsx';

    //         $result = $this->importOrchestrator->importFromFtp(
    //             $ftpConfig,
    //             $store->region_id,
    //             auth()->id(),
    //             $remotePath
    //         );

    //         return redirect()->back()->with('ftp_queued', $result);

    //     } catch (\Exception $e) {
    //         Log::error('FTP import queuing failed: ' . $e->getMessage(), [
    //             'store_id' => $request->store_id,
    //             'user_id' => auth()->id()
    //         ]);

    //         return redirect()->back()->withErrors(['message' => $e->getMessage()]);
    //     }
    // }

    /**
     * Show FTP import form – now with FTP sources for products
     */
    // public function ftpImportIndex()
    // {
    //     // Active regions (keep for possible future use or filters)
    //     $regions = Region::where('status', true)->get();

    //     // PriceStock regions (unchanged – for right column)
    //     $priceStockRegions = PriceStockRegion::where('status', true)->with('ftpSource')->get();

    //     // NEW: FTP sources that have a product_file_url (dedicated to product imports)
    //     $productFtpSources = \App\Models\FtpSource::whereNotNull('product_file_url')
    //         ->with('region') // to display region name if needed
    //         ->get();

    //     return view('admin.productsandstock.import-export.ftp-import', compact(
    //         'regions',
    //         'priceStockRegions',
    //         'productFtpSources'
    //     ));
    // }

    // /**
    //  * Handle FTP import for products – now using selected FTP source
    //  */
    // public function importFromFtp(Request $request)
    // {
    //     $request->validate([
    //         'ftp_source_id' => 'required|exists:ftp_sources,id',
    //         'import_type' => 'required|in:products'
    //     ]);

    //     try {
    //         $ftpSource = \App\Models\FtpSource::findOrFail($request->ftp_source_id);

    //         if (empty($ftpSource->product_file_url)) {
    //             return redirect()->back()->withErrors([
    //                 'ftp_source_id' => 'Selected FTP source has no product file path configured.'
    //             ]);
    //         }

    //         // Get the region from the FTP source (required for import)
    //         if (!$ftpSource->region_id) {
    //             return redirect()->back()->withErrors([
    //                 'ftp_source_id' => 'FTP source is not linked to a region.'
    //             ]);
    //         }

    //         // Build FTP config
    //         $ftpConfig = [
    //             'host' => $ftpSource->host,
    //             'port' => $ftpSource->port ?? 21,
    //             'username' => $ftpSource->username,
    //             'password' => $ftpSource->password,
    //             'passive' => true, // recommended
    //         ];

    //         $remotePath = $ftpSource->product_file_url;

    //         $result = $this->importOrchestrator->importFromFtp(
    //             $ftpConfig,
    //             $ftpSource->region_id,
    //             auth()->id(),
    //             $remotePath
    //         );

    //         return redirect()->back()->with('ftp_queued', $result);

    //     } catch (\Exception $e) {
    //         Log::error('FTP product import queuing failed: ' . $e->getMessage(), [
    //             'ftp_source_id' => $request->ftp_source_id,
    //             'user_id' => auth()->id()
    //         ]);

    //         return redirect()->back()->withErrors(['message' => $e->getMessage()]);
    //     }
    // }

    public function ftpImportIndex()
    {
        // Only show FTP sources that have at least one import type configured
        $productFtpSources = \App\Models\FtpSource::where(function ($query) {
            $query->whereNotNull('product_file_url')
                ->orWhereNotNull('prices_file_url');
        })
            ->whereNotNull('host')
            ->whereNotNull('username')
            ->whereNotNull('password')
            ->with(['region', 'priceStockRegion'])
            ->get();

        return view('admin.productsandstock.import-export.ftp-import', compact('productFtpSources'));
    }

    /**
     * Handle unified FTP import (products and/or prices & stock)
     */
    public function importFromFtp(Request $request)
    {
        $request->validate([
            'ftp_source_id' => 'required|exists:ftp_sources,id',
            'import_type' => 'required|in:unified'
        ]);

        try {
            $ftpSource = \App\Models\FtpSource::with(['region', 'priceStockRegion'])->findOrFail($request->ftp_source_id);

            if (!$ftpSource->hasAnyImport()) {
                return redirect()->back()->withErrors([
                    'ftp_source_id' => 'Selected FTP source has no import files configured.'
                ]);
            }

            $ftpConfig = [
                'host' => $ftpSource->host,
                'port' => $ftpSource->port ?? 21,
                'username' => $ftpSource->username,
                'password' => $ftpSource->password,
                'passive' => true,
            ];

            $queuedMessages = [];
            $historyIds = [];

            // ---------- PRODUCT IMPORT ----------
            if ($ftpSource->hasProductImport()) {
                $result = $this->importOrchestrator->importFromFtp(
                    $ftpConfig,
                    $ftpSource->region_id,
                    auth()->id(),
                    $ftpSource->product_file_url
                );

                $queuedMessages[] = "Products import queued (file: {$ftpSource->product_file_url})";
                $historyIds[] = $result['history_id'];
            }

            // ---------- PRICES & STOCK IMPORT ----------
            if ($ftpSource->hasPriceStockImport()) {
                $result = $this->importOrchestrator->importPriceStockFromFtp(
                    $ftpConfig,
                    $ftpSource->priceStockRegion->id,
                    auth()->id(),
                    $ftpSource->prices_file_url
                );

                $queuedMessages[] = "Prices & Stock import queued (file: {$ftpSource->prices_file_url})";
                $historyIds[] = $result['history_id'];
            }

            $message = implode(' | ', $queuedMessages);

            return redirect()->back()->with('ftp_queued', [
                'message' => $message,
                'history_ids' => $historyIds
            ]);

        } catch (\Exception $e) {
            Log::error('Unified FTP import failed', [
                'ftp_source_id' => $request->ftp_source_id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->withErrors(['message' => 'Import failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Handle Price & Stock FTP import
     */
    public function importPriceStockFromFtp(Request $request)
    {
        $request->validate([
            'price_stock_region_id' => 'required|exists:price_stock_regions,id'
        ]);

        try {
            $priceStockRegion = PriceStockRegion::with('ftpSource')->findOrFail($request->price_stock_region_id);

            if (!$priceStockRegion->ftpSource) {
                return redirect()->back()->withErrors([
                    'price_stock_region_id' => 'FTP source is not configured for region "' . $priceStockRegion->name . '".'
                ]);
            }

            $ftpSource = $priceStockRegion->ftpSource;

            if (empty($ftpSource->host) || empty($ftpSource->username) || empty($ftpSource->password)) {
                return redirect()->back()->withErrors([
                    'price_stock_region_id' => 'FTP credentials incomplete for "' . $ftpSource->name . '".'
                ]);
            }

            // Create import history
            $history = ImportHistory::create([
                'user_id' => auth()->id(),
                'region_id' => null,
                'filename' => 'FTP_PriceStock_' . $priceStockRegion->name . '_' . time() . '.xlsx',
                'status' => 0,
            ]);

            // Dispatch price/stock import job
            \App\Jobs\ProcessPriceStockFtpImport::dispatch(
                $priceStockRegion->id,
                $history->id
            )->delay(now()->addSeconds(2));

            return redirect()->back()->with('ftp_queued', [
                'message' => 'Price & Stock FTP import queued successfully.',
                'region' => $priceStockRegion->name,
                'history_id' => $history->id
            ]);

        } catch (\Exception $e) {
            Log::error('Price Stock FTP import queuing failed: ' . $e->getMessage(), [
                'price_stock_region_id' => $request->price_stock_region_id,
                'user_id' => auth()->id()
            ]);

            return redirect()->back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    /**
     * Display import history logs
     */
    public function history(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $allowed = [10, 25, 50, 100, 500];
        if (!in_array($perPage, $allowed)) {
            $perPage = 10;
        }

        $histories = ImportHistory::with(['region', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return view('admin.history-logs.history', compact('histories', 'perPage'));
    }

    /**
     * Show detailed logs for a specific import history
     */
    public function showHistory($id)
    {
        $history = ImportHistory::with(['region', 'user'])->findOrFail($id);
        return view('admin.history-logs.history-show', compact('history'));
    }

    /**
     * Download imported file from history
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
