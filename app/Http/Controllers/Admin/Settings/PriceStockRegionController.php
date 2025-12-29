<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\FtpSource;
use App\Models\PriceStockRegion;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PriceStockRegionController extends Controller
{
    public function __construct()
    {
        // View permission for index
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->hasPermission('price-stock-regions','can_view')) {
                abort(403);
            }
            return $next($request);
        })->only(['index']);

        // Create permission
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->hasPermission('price-stock-regions','can_create')) {
                abort(403);
            }
            return $next($request);
        })->only(['store']);

        // Update permission
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->hasPermission('price-stock-regions','can_update')) {
                abort(403);
            }
            return $next($request);
        })->only(['update']);

        // Delete permission
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->hasPermission('price-stock-regions','can_delete')) {
                abort(403);
            }
            return $next($request);
        })->only(['destroy']);
    }

    public function index()
    {
        $psr = PriceStockRegion::orderBy('id','desc')->paginate(15);
        $ftpSources = FtpSource::all(); // For FTP source dropdown
        return view('admin.settings.price-stock-regions.index', compact('psr','ftpSources'));
    }

    public function create()
    {
        return redirect()->route('admin.price-stock-regions.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:price_stock_regions,code',
            'name' => 'required|string|max:100',
            'status' => 'required|boolean',
            'email_to' => 'nullable|string|max:255',
            'cc' => 'nullable|string',
            'ftp_source_id' => 'nullable|exists:ftp_sources,id',
        ]);

        $psr = PriceStockRegion::create($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Region created successfully.',
                'psr' => $psr
            ]);
        }

        return redirect()->route('admin.price-stock-regions.index')
            ->with('success', 'Region created successfully.');
    }

    public function edit(PriceStockRegion $priceStockRegion)
    {
        return redirect()->route('admin.price-stock-regions.index');
    }

    public function update(Request $request, PriceStockRegion $priceStockRegion)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('price_stock_regions')->ignore($priceStockRegion->id)],
            'name' => 'required|string|max:100',
            'status' => 'required|boolean',
            'email_to' => 'nullable|string|max:255',
            'cc' => 'nullable|string',
            'ftp_source_id' => 'nullable|exists:ftp_sources,id',
        ]);

        $priceStockRegion->update($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Region updated successfully.',
                'psr' => $priceStockRegion
            ]);
        }

        return redirect()->route('admin.price-stock-regions.index')
            ->with('success', 'Region updated successfully.');
    }

    public function destroy(PriceStockRegion $priceStockRegion)
    {
        $priceStockRegion->delete();

        if (request()->expectsJson() || request()->has('ajax')) {
            return response()->json([
                'success' => true,
                'message' => 'Region deleted successfully'
            ]);
        }

        return redirect()->route('admin.price-stock-regions.index')
            ->with('success', 'Region deleted successfully.');
    }
}
