<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UnifiedFtpImport;
use App\Models\Store;
use App\Models\Region;
use App\Models\PriceStockRegion;
use App\Jobs\ProcessUnifiedFtpImportJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UnifiedFtpImportController extends Controller
{
    public function index()
    {
        $ftpSources = Store::all();
        $dataRegions = Region::where('status', 1)->get();
        $priceStockRegions = PriceStockRegion::where('status', 1)->get();

        return view('admin.unified-ftp-import.index', compact(
            'ftpSources',
            'dataRegions',
            'priceStockRegions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ftp_source_id' => 'required|exists:stores,id',
            'remote_file_path' => 'required|string|max:500',
            'import_product_data' => 'boolean',
            'product_data_region_id' => 'required_if:import_product_data,true|nullable|exists:data_regions,id',
            'import_price_stock' => 'boolean',
            'price_stock_region_id' => 'required_if:import_price_stock,true|nullable|exists:price_stock_regions,id',
            'vendor_name' => 'required_if:import_price_stock,true|nullable|string|max:200',
        ]);

        // Validate at least one import type is selected
        if (!$request->import_product_data && !$request->import_price_stock) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one import type (Product Data or Price/Stock)'
            ], 422);
        }

        try {
            // Create import record
            $import = UnifiedFtpImport::create([
                'ftp_source_id' => $validated['ftp_source_id'],
                'user_id' => Auth::id(),
                'trigger_type' => 'manual',
                'remote_file_path' => $validated['remote_file_path'],
                'product_data_region_id' => $request->import_product_data ? $validated['product_data_region_id'] : null,
                'price_stock_region_id' => $request->import_price_stock ? $validated['price_stock_region_id'] : null,
                'vendor_name' => $request->import_price_stock ? $validated['vendor_name'] : null,
                'status' => 'pending',
            ]);

            // Dispatch job to queue
            ProcessUnifiedFtpImportJob::dispatch($import->id);

            return response()->json([
                'success' => true,
                'message' => 'Import job has been queued successfully',
                'import_id' => $import->id,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create import job: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function history()
    {
        $imports = UnifiedFtpImport::with([
            'ftpSource',
            'user',
            'productDataRegion',
            'priceStockRegion'
        ])
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('admin.unified-ftp-import.history', compact('imports'));
    }

    public function show(UnifiedFtpImport $import)
    {
        $import->load([
            'ftpSource',
            'user',
            'productDataRegion',
            'priceStockRegion'
        ]);

        return view('admin.unified-ftp-import.show', compact('import'));
    }

    public function status(UnifiedFtpImport $import)
    {
        return response()->json([
            'status' => $import->status,
            'product_import_status' => $import->product_import_status,
            'price_import_status' => $import->price_import_status,
            'products_processed' => $import->products_processed,
            'products_failed' => $import->products_failed,
            'prices_processed' => $import->prices_processed,
            'prices_failed' => $import->prices_failed,
            'completed_at' => $import->completed_at?->format('Y-m-d H:i:s'),
            'duration' => $import->total_duration_seconds,
        ]);
    }

    // For AJAX DataTable
    public function datatable(Request $request)
    {
        $query = UnifiedFtpImport::with([
            'ftpSource',
            'user',
            'productDataRegion',
            'priceStockRegion'
        ]);

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('trigger_type')) {
            $query->where('trigger_type', $request->trigger_type);
        }

        $totalRecords = $query->count();

        $start = $request->input('start', 0);
        $length = $request->input('length', 50);

        $data = $query->orderBy('created_at', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        $result = $data->map(function ($import) {
            return [
                'id' => $import->id,
                'ftp_source' => $import->ftpSource->name ?? 'N/A',
                'user' => $import->user->name ?? 'System',
                'trigger_type' => ucfirst($import->trigger_type),
                'product_region' => $import->productDataRegion->name ?? 'N/A',
                'price_region' => $import->priceStockRegion->name ?? 'N/A',
                'vendor' => $import->vendor_name ?? 'N/A',
                'status' => $import->status,
                'product_status' => $import->product_import_status,
                'price_status' => $import->price_import_status,
                'products_processed' => $import->products_processed,
                'prices_processed' => $import->prices_processed,
                'duration' => $import->total_duration_seconds ? gmdate("H:i:s", $import->total_duration_seconds) : 'N/A',
                'created_at' => $import->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data' => $result
        ]);
    }
}
