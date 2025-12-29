<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CurrentPriceStock;
use App\Models\Product;
use App\Models\PriceStockHistory;
use App\Models\PriceStockRegion;
use App\Models\Vendor;
use App\Models\Manufacturer;
use App\Models\Condition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PriceStockController extends Controller
{
    public function index()
    {
        $regions = PriceStockRegion::where('status', 1)->get();
        $vendors = Vendor::where('status', 1)->get();
        $manufacturers = Manufacturer::where('status', 1)->get();
        $conditions = Condition::where('status', 1)->get();

        return view('admin.price-stock.index', compact(
            'regions',
            'vendors',
            'manufacturers',
            'conditions'
        ));
    }

    public function datatable(Request $request)
    {
        $query = CurrentPriceStock::with([
            'product',
            'priceStockRegion',
            'vendor',
            'manufacturer',
            'condition'
        ]);

        // Apply filters
        if ($request->filled('region_id')) {
            $query->where('price_stock_region_id', $request->region_id);
        }

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('manufacturer_id')) {
            $query->where('manufacturer_id', $request->manufacturer_id);
        }

        if ($request->filled('condition_id')) {
            $query->where('condition_id', $request->condition_id);
        }

        if ($request->filled('sku')) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('sku', 'like', '%' . $request->sku . '%');
            });
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        if ($request->filled('min_qty')) {
            $query->where('qty', '>=', $request->min_qty);
        }

        if ($request->filled('days_stale')) {
            $query->where('last_updated', '<=', now()->subDays($request->days_stale));
        }

        // DataTables parameters
        $start = $request->input('start', 0);
        $length = $request->input('length', 50);
        $searchValue = $request->input('search.value');

        if ($searchValue) {
            $query->where(function ($q) use ($searchValue) {
                $q->whereHas('product', function ($sq) use ($searchValue) {
                    $sq->where('sku', 'like', "%{$searchValue}%");
                })
                ->orWhere('title', 'like', "%{$searchValue}%");
            });
        }

        $totalRecords = $query->count();
        $filteredRecords = $totalRecords;

        $data = $query->orderBy('last_updated', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        $result = $data->map(function ($item) {
            return [
                'id' => $item->id,
                'sku' => $item->product->sku ?? 'N/A',
                'title' => $item->title ?? 'N/A',
                'region' => $item->priceStockRegion->name ?? 'N/A',
                'vendor' => $item->vendor->name ?? 'N/A',
                'manufacturer' => $item->manufacturer->name ?? 'N/A',
                'condition' => $item->condition->name ?? 'N/A',
                'cost' => number_format($item->cost, 2),
                'price' => number_format($item->price, 2),
                'margin' => $item->margin_percentage,
                'qty' => $item->qty,
                'last_updated' => $item->last_updated->diffForHumans(),
                'product_id' => $item->product_id,
            ];
        });

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $result
        ]);
    }

    public function show($productId, Request $request)
    {
        $product = Product::findOrFail($productId);

        // Current prices from all vendors
        $currentPrices = CurrentPriceStock::with([
            'vendor',
            'condition',
            'priceStockRegion',
            'manufacturer'
        ])
            ->where('product_id', $productId)
            ->orderBy('price', 'asc')
            ->get();

        // Historical data with filters
        $historyQuery = PriceStockHistory::with([
            'vendor',
            'condition',
            'priceStockRegion',
            'manufacturer'
        ])
            ->where('product_id', $productId);

        if ($request->filled('vendor_id')) {
            $historyQuery->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('region_id')) {
            $historyQuery->where('price_stock_region_id', $request->region_id);
        }

        if ($request->filled('date_from')) {
            $historyQuery->where('recorded_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $historyQuery->where('recorded_date', '<=', $request->date_to);
        } else {
            // Default to last 3 months
            $historyQuery->where('recorded_date', '>=', now()->subMonths(3));
        }

        $history = $historyQuery->orderBy('recorded_date', 'desc')->paginate(100);

        // Get chart data for price trends
        $chartData = $this->getPriceChartData($productId, $request);

        $vendors = Vendor::where('status', 1)->get();
        $regions = PriceStockRegion::where('status', 1)->get();

        return view('admin.price-stock.show', compact(
            'product',
            'currentPrices',
            'history',
            'chartData',
            'vendors',
            'regions'
        ));
    }

    private function getPriceChartData($productId, Request $request)
    {
        $query = PriceStockHistory::where('product_id', $productId)
            ->where('recorded_date', '>=', now()->subMonths(3));

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        $data = $query->with('vendor')
            ->orderBy('recorded_date', 'asc')
            ->get()
            ->groupBy('vendor_id');

        $chartData = [];
        foreach ($data as $vendorId => $records) {
            $vendorName = $records->first()->vendor->name;
            $chartData[$vendorName] = [
                'dates' => $records->pluck('recorded_date')->map(fn($d) => $d->format('Y-m-d'))->toArray(),
                'prices' => $records->pluck('price')->toArray(),
                'quantities' => $records->pluck('qty')->toArray(),
            ];
        }

        return $chartData;
    }

    public function staleProducts(Request $request)
    {
        $days = $request->input('days', 30);

        $staleProducts = DB::table('current_price_stock as cps')
            ->join('products as p', 'cps.product_id', '=', 'p.id')
            ->join('price_stock_regions as psr', 'cps.price_stock_region_id', '=', 'psr.id')
            ->leftJoin('manufacturers as m', 'cps.manufacturer_id', '=', 'm.id')
            ->select(
                'p.id',
                'p.sku',
                'cps.title',
                'psr.name as region_name',
                'm.name as manufacturer_name',
                DB::raw('MAX(cps.last_updated) as last_update')
            )
            ->where('cps.last_updated', '<=', now()->subDays($days))
            ->groupBy('p.id', 'p.sku', 'cps.title', 'psr.name', 'm.name')
            ->paginate(50);

        return view('admin.price-stock.stale', compact('staleProducts', 'days'));
    }

    public function exportExcel(Request $request)
    {
        // Implementation for Excel export
        // You can use Laravel Excel package or generate CSV

        $query = CurrentPriceStock::with([
            'product',
            'priceStockRegion',
            'vendor',
            'manufacturer',
            'condition'
        ]);

        // Apply same filters as datatable
        if ($request->filled('region_id')) {
            $query->where('price_stock_region_id', $request->region_id);
        }
        // ... other filters

        $data = $query->get();

        // Generate CSV
        $filename = 'price_stock_' . date('Y-m-d_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');

            // Headers
            fputcsv($file, [
                'SKU', 'Title', 'Region', 'Vendor', 'Manufacturer',
                'Condition', 'Cost', 'Price', 'Qty', 'Last Updated'
            ]);

            foreach ($data as $row) {
                fputcsv($file, [
                    $row->product->sku,
                    $row->title,
                    $row->priceStockRegion->name,
                    $row->vendor->name,
                    $row->manufacturer->name ?? '',
                    $row->condition->name,
                    $row->cost,
                    $row->price,
                    $row->qty,
                    $row->last_updated->format('Y-m-d H:i:s')
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
