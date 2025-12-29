<?php

namespace App\Http\Controllers\Admin\ProductsAndStock;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\Region;
use App\Services\ProductFlatSyncService;
use App\Services\DashboardStatsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProductsExport;

class ProductController extends Controller
{
    private const CACHE_TTL = 3600;
    private $flatSyncService;
    private $dashboardStatsService;

    public function __construct(
        ProductFlatSyncService $flatSyncService,
        DashboardStatsService $dashboardStatsService
    ) {
        $this->flatSyncService = $flatSyncService;
        $this->dashboardStatsService = $dashboardStatsService;
    }

    public function index(Request $request)
    {
        // Get ALL enabled attributes dynamically
        $attributes = Cache::remember('enabled_attributes_all', self::CACHE_TTL, function () {
            return Attribute::where('is_enabled', 1)
                ->where('is_used_in_grid', 1)

                ->orderBy('sort_order')->get();
        });

        $regions = Cache::remember('active_regions', self::CACHE_TTL, function () {
            return Region::where('status', 1)->get();
        });

        return view('admin.productsandstock.products.index', compact('attributes', 'regions'));
    }

    /**
     * OPTIMIZED DataTable using dynamic flat table - blazing fast!
     */
    public function dataTable(Request $request)
    {
        $draw = (int) $request->get('draw', 1);
        $start = (int) $request->get("start", 0);
        $length = (int) $request->get("length", 100);
        $search = $request->get('search')['value'] ?? '';
        $regionId = $request->get('region_id') ?? null;
        $skuSearch = $request->get('search_by') ?? '';

        try {
            // Use flat table for blazing fast queries
            $query = DB::table('product_flat as pf');

            // Apply filters
            if ($regionId) {
                $query->where('pf.region_id', $regionId);
            }

            if (!empty($skuSearch)) {
                $query->where('pf.sku', 'like', $skuSearch . '%');
            }

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('pf.sku', 'like', '%' . $search . '%');

                    // Also search in title if it exists
                    if (Schema::hasColumn('product_flat', 'title')) {
                        $q->orWhere('pf.title', 'like', '%' . $search . '%');
                    }
                });
            }

            // Count queries
            $totalRecords = DB::table('product_flat as pf')
                ->when($regionId, fn($q) => $q->where('region_id', $regionId))
                ->count();

            $filteredRecords = (clone $query)->count();

            // Get displayable attributes from cache
            $displayAttributes = Cache::remember('display_attributes', self::CACHE_TTL, function () {
                return Attribute::where('is_enabled', 1)
                    ->where('is_used_in_grid', 1) // Only show in admin grid
                    ->orderBy('sort_order')
                    ->get(['id', 'code', 'frontend_label', 'backend_type']);
            });

            // Build dynamic select - include ALL display attributes
            $selectColumns = ['pf.product_id', 'pf.sku', 'pf.region_id', 'pf.measurement_system', 'pf.region_name'];

            foreach ($displayAttributes as $attr) {
                // Check if column exists in flat table
                if (Schema::hasColumn('product_flat', $attr->code)) {
                    $selectColumns[] = 'pf.' . $attr->code;
                }
            }


            // Get paginated results
            $products = $query
                ->select($selectColumns)
                ->orderBy('pf.product_id', 'desc')
                ->skip($start)
                ->take($length)
                ->get();

            // Format data dynamically
            $data = [];
            foreach ($products as $index => $product) {
                $system = $product->measurement_system ?? 'kg_cm';

                $row = [
                    'DT_RowIndex' => $start + $index + 1,
                    'sku' => htmlspecialchars($product->sku),
                ];

                // Add each display attribute as a separate key
                // This ensures DataTables can find them by name
                foreach ($displayAttributes as $attr) {
                    $value = null;

                    // Check if property exists on product object
                    if (property_exists($product, $attr->code)) {
                        $value = $product->{$attr->code};
                    }

                    // Apply conversions for dimensions
                    if (in_array($attr->code, ['weight', 'length', 'width', 'height']) && $value !== null) {
                        $value = $this->convert($value, $attr->code, $system);
                    }

                    // Add column with both attribute_ID format AND code format
                    // This ensures compatibility with different DataTable configurations
                    $formattedValue = $this->formatValue($value);
                    $row['attribute_' . $attr->id] = $formattedValue; // For attribute_ID format
                    $row[$attr->code] = $formattedValue; // For direct code format (e.g., 'title')
                }

                $row['actions'] = $this->getActionButtons($product->product_id, $product->region_id, $product->sku);

                $data[] = $row;
            }

            return response()->json([
                "draw" => $draw,
                "recordsTotal" => $totalRecords,
                "recordsFiltered" => $filteredRecords,
                "data" => $data
            ]);

        } catch (\Exception $e) {
            Log::error('DataTable error: ' . $e->getMessage() . ' | Line: ' . $e->getLine());
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Failed to load data: ' . $e->getMessage()
            ], 500);
        }
    }

    private function convert($value, $type, $system)
    {
        if ($value === null || $system === 'kg_cm' || $value == 0) {
            return $value == 0 ? null : $value;
        }

        $isWeight = $type === 'weight';
        if ($isWeight) {
            $converted = round($value * 2.20462, 2);
            return rtrim(rtrim(number_format($converted, 2, '.', ''), '0'), '.') . ' lbs';
        } else {
            $converted = round($value / 2.54, 2);
            return rtrim(rtrim(number_format($converted, 2, '.', ''), '0'), '.') . ' in';
        }
    }

    // private function formatValue($value)
    // {
    //     if ($value === null || $value === '' || $value == 0) {
    //         return '<span class="text-gray-400">—</span>';
    //     }

    //     if (is_string($value) && strlen($value) > 28) {
    //         $truncated = substr($value, 0, 28) . '...';
    //         return '<span class="title-truncate" title="' . htmlspecialchars($value) . '">' . htmlspecialchars($truncated) . '</span>';
    //     }

    //     if (is_numeric($value)) {
    //         $formatted = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    //         return '<span>' . htmlspecialchars($formatted) . '</span>';
    //     }

    //     return '<span>' . htmlspecialchars($value) . '</span>';
    // }

    private function formatValue($value)
    {
        if ($value === null || $value === '' || $value == 0) {
            return '<span class="text-gray-400">—</span>';
        }

        // Strip HTML tags first
        $value = strip_tags($value);

        if (strlen($value) > 28) {
            $truncated = substr($value, 0, 28) . '...';
            return '<span class="title-truncate text-sm" title="' . htmlspecialchars($value) . '">' . htmlspecialchars($truncated) . '</span>';
        }

        if (is_numeric($value)) {
            $formatted = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
            return '<span class="text-sm">' . htmlspecialchars($formatted) . '</span>';
        }

        return '<span class="text-sm">' . htmlspecialchars($value) . '</span>';
    }

    // private function getActionButtons($productId, $regionId, $sku)
    // {
    //     $editUrl = route('admin.products.edit', [$productId, $regionId]);
    //     $publicUrl = route('public.products.show', [$sku, $regionId]);

    //     return '
    //     <div class="flex justify-center gap-2">
    //         <a href="' . $publicUrl . '" class="action-btn-view" title="View" target="_blank">
    //             <i class="far fa-eye text-sm"></i>
    //         </a>
    //         <a href="' . $editUrl . '" class="action-btn-edit" title="Edit">
    //             <i class="far fa-edit text-sm"></i>
    //         </a>
    //         <form action="' . route('admin.products.destroy', $productId) . '" method="POST" class="inline-block">
    //             ' . csrf_field() . method_field('DELETE') . '
    //             <button type="submit" class="action-btn-delete" title="Delete" onclick="return confirm(\'Delete this product?\')">
    //                 <i class="fas fa-trash text-sm"></i>
    //             </button>
    //         </form>
    //     </div>';
    // }

    private function getActionButtons($productId, $regionId, $sku)
    {
        $user = auth()->user(); // Get currently logged-in user

        $buttons = '<div class="flex justify-center gap-2">';

        // View button
        if ($user->canView('products')) {
            $publicUrl = route('public.products.show', [$sku, $regionId]);
            $buttons .= '<a href="' . $publicUrl . '" class="action-btn-view" title="View" target="_blank">
                        <i class="far fa-eye text-sm"></i>
                     </a>';
        }

        // Edit button
        if ($user->canUpdate('products')) {
            $editUrl = route('admin.products.edit', [$productId, $regionId]);
            $buttons .= '<a href="' . $editUrl . '" class="action-btn-edit" title="Edit">
                        <i class="far fa-edit text-sm"></i>
                     </a>';
        }

        // Delete button
        if ($user->canDelete('products')) {
            $deleteUrl = route('admin.products.destroy', $productId);
            $buttons .= '<form action="' . $deleteUrl . '" method="POST" class="inline-block">
                        ' . csrf_field() . method_field('DELETE') . '
                        <button type="submit" class="action-btn-delete" title="Delete" onclick="return confirm(\'Delete this product?\')">
                            <i class="fas fa-trash text-sm"></i>
                        </button>
                     </form>';
        }

        $buttons .= '</div>';

        return $buttons;
    }

    public function create()
    {
        $regions = Region::where('status', 1)->get();
        $attributes = Attribute::where('is_enabled', 1)->orderBy('sort_order')->get();
        return view('admin.productsandstock.products.create', compact('regions', 'attributes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'sku' => 'required|max:100',
            'regions' => 'required|exists:regions,id',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::firstOrCreate(['sku' => $request->sku]);
            $regionId = $request->regions;

            if (!$product->wasRecentlyCreated) {
                $exists = DB::table('product_region_data')
                    ->where('product_id', $product->id)
                    ->where('region_id', $regionId)
                    ->exists();

                if ($exists) {
                    DB::rollBack();
                    return back()->withInput()->with('error', 'Region already exists for this SKU');
                }
            }

            $attributes = Attribute::where('is_enabled', 1)->get();
            $attributesData = [];

            foreach ($attributes as $attribute) {
                $value = $request->input('attribute_' . $attribute->id);
                if ($value === null || $value === '')
                    continue;
                $attributesData[$attribute->id] = ['value' => $value];
            }

            DB::table('product_region_data')->insert([
                'product_id' => $product->id,
                'region_id' => $regionId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($attributesData as $attrId => $data) {
                $attr = $attributes->find($attrId);
                $table = 'product_values_' . $attr->backend_type;

                DB::table($table)->insert([
                    'product_id' => $product->id,
                    'region_id' => $attr->is_region_specific ? $regionId : 0,
                    'attribute_id' => $attrId,
                    'language_id' => $attr->is_translatable ? 1 : 0,
                    'value' => $data['value'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Sync to flat table
            $this->flatSyncService->syncProductRegion($product->id, $regionId);
            $this->dashboardStatsService->quickRefresh();

            Cache::forget('products_count_*');
            DB::commit();
            return redirect()->route('admin.products.index')->with('success', 'Product created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product creation error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to create product');
        }
    }

    public function edit(Product $product, $regionId = null)
    {
        $regions = Region::where('status', 1)->get();
        $attributes = Attribute::where('is_enabled', 1)->orderBy('sort_order')->get();

        $regionData = DB::table('product_region_data')
            ->where('product_id', $product->id)
            ->when($regionId, fn($q) => $q->where('region_id', $regionId))
            ->orderBy('created_at', 'desc')
            ->first();

        $regionId = $regionData->region_id ?? null;
        $selectedRegion = Region::find($regionId);

        $attributeValues = [];
        foreach ($attributes as $attribute) {
            $rawValueData = Product::getAttributeValueFor($product->id, $attribute, $regionId);
            $attributeValues[$attribute->id] = ['value' => $rawValueData['value']];
        }

        $images = $product->mediaForRegion($regionId);

        return view('admin.productsandstock.products.edit', compact('product', 'regions', 'attributes', 'regionData', 'attributeValues', 'regionId', 'selectedRegion', 'images'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'sku' => 'required|max:100|unique:products,sku,' . $product->id,
            'regions' => 'required|exists:regions,id',
        ]);

        DB::beginTransaction();
        try {
            $product->update(['sku' => $request->sku]);
            $attributes = Attribute::where('is_enabled', 1)->get();
            $attributesData = [];

            foreach ($attributes as $attribute) {
                $value = $request->input('attribute_' . $attribute->id);
                $attributesData[$attribute->id] = ['value' => $value];
            }

            $product->updateWithRegionAndAttributes($request->regions, $attributesData);

            // Sync to flat table
            $this->flatSyncService->syncProductRegion($product->id, $request->regions);
            $this->dashboardStatsService->quickRefresh();

            Cache::forget('products_count_*');
            DB::commit();

            return redirect()->route('admin.products.index')->with('success', 'Product updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product update error: ' . $e->getMessage());
            return back()->with('error', 'Failed to update product');
        }
    }

    public function destroy(Product $product)
    {
        try {
            $product->deleteWithRelations();

            // Flat table will be auto-deleted via CASCADE
            $this->dashboardStatsService->quickRefresh();
            Cache::forget('products_count_*');
            return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete product');
        }
    }

    public function publicShow($sku, $regionId)
    {
        // Try flat table first for faster reads
        $flatData = DB::table('product_flat')
            ->where('sku', $sku)
            ->where('region_id', $regionId)
            ->first();

        if (!$flatData) {
            abort(404);
        }

        $product = Product::where('sku', $sku)->firstOrFail();
        $region = Region::findOrFail($regionId);

        // Build attribute values dynamically from flat data
        $attributes = Attribute::where('is_enabled', 1)->get(['code', 'frontend_label']);
        $attributeValues = [];

        foreach ($attributes as $attr) {
            $value = property_exists($flatData, $attr->code) ? $flatData->{$attr->code} : null;
            $attributeValues[strtolower($attr->code)] = [
                'label' => $attr->frontend_label,
                'value' => $value ?? '—'
            ];
        }

        $title = $flatData->title ?? $product->sku;
        $descriptionTab = $flatData->description ?? '';
        $technicalDetails = $flatData->technical_details ?? '';
        $shortDescription = $flatData->short_description ?? '';

        $media = DB::table('product_media as pm')
            ->join('media_gallery as mg', 'pm.media_gallery_id', '=', 'mg.id')
            ->where('pm.product_id', $product->id)
            ->where('pm.region_id', $regionId)
            ->select('mg.file_path', 'pm.is_canonical')
            ->orderBy('pm.created_at', 'asc')
            ->get();

        $imageUrls = $media->map(fn($m) => Storage::url($m->file_path));
        $primaryIndex = $media->search(fn($m) => $m->is_canonical == 1) ?? 0;

        if ($imageUrls->isEmpty()) {
            $imageUrls = collect(['https://via.placeholder.com/400x400?text=No+Image']);
            $primaryIndex = 0;
        }

        return view('public.product-detail', compact('product', 'region', 'title', 'attributeValues', 'descriptionTab', 'technicalDetails', 'shortDescription', 'imageUrls', 'primaryIndex'));
    }

    /**
     * Export products to Excel (applies same filters as DataTable)
     */
    public function exportExcel(Request $request)
    {
        $regionId = $request->get('region_id') ?? null;
        $skuSearch = $request->get('search_by') ?? '';

        return Excel::download(
            new ProductsExport($regionId, $skuSearch),
            'products_' . date('Y-m-d_H-i-s') . '.xlsx'
        );
    }

}
