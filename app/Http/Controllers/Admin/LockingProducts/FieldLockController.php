<?php

namespace App\Http\Controllers\Admin\LockingProducts;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\Region;
use App\Models\User;
use App\Models\ProductLockHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Services\ProductFlatSyncService;

class FieldLockController extends Controller
{
    protected $flatSyncService;

    public function __construct(ProductFlatSyncService $flatSyncService)
    {
        $this->flatSyncService = $flatSyncService;
    }

    public function index()
    {
        $regions = Region::where('status', 1)->get();
        $attributes = Attribute::where('is_enabled', 1)->orderBy('sort_order')->get();

        return view('admin.locking-products.index', compact('regions', 'attributes'));
    }

    /**
     * ✅ BLAZING FAST: Direct query on product_flat (same as ProductController)
     * No UNION queries, no value table scanning - pure speed!
     */
    public function getProductsDataTable(Request $request)
    {
        $draw = (int) $request->get('draw', 1);
        $start = (int) $request->get('start', 0);
        $length = (int) $request->get('length', 50);
        $search = $request->get('search')['value'] ?? '';
        $regionId = $request->get('region_id');
        $action = $request->get('action');

        if (!$regionId || !$action) {
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        try {
            // ✅ Simple, fast query - exactly like ProductController
            $query = DB::table('product_flat as pf')
                ->where('pf.region_id', $regionId)
                ->select('pf.product_id as id', 'pf.sku');

            // Apply search
            if (!empty($search)) {
                $query->where('pf.sku', 'like', '%' . $search . '%');
            }

            // Count queries (cached for speed)
            $cacheKey = "field_lock_count_{$regionId}";
            $totalRecords = Cache::remember($cacheKey, 300, function () use ($regionId) {
                return DB::table('product_flat')
                    ->where('region_id', $regionId)
                    ->count();
            });

            $filteredRecords = (clone $query)->count();

            // Get paginated data
            $products = $query
                ->orderBy('pf.sku')
                ->skip($start)
                ->take($length)
                ->get();

            // Format data
            $data = [];
            foreach ($products as $product) {
                $data[] = [
                    'id' => $product->id,
                    'sku' => htmlspecialchars($product->sku)
                ];
            }

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            \Log::error('Field lock datatable error: ' . $e->getMessage());
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Failed to load products'
            ], 500);
        }
    }

    /**
     * ✅ ULTRA-OPTIMIZED: Get attributes with single batch query per table
     */
    public function getProductAttributesOptimized($productId, $regionId, $action)
    {
        try {
            $cacheKey = "field_attrs_{$productId}_{$regionId}_{$action}";

            // Cache for 2 minutes
            $result = Cache::remember($cacheKey, 120, function () use ($productId, $regionId, $action) {
                $attributes = Attribute::where('is_enabled', 1)
                    ->select('id', 'frontend_label', 'backend_type', 'is_region_specific', 'is_translatable')
                    ->orderBy('sort_order')
                    ->get();

                if ($attributes->isEmpty()) {
                    return [];
                }

                $valueTables = [
                    'varchar' => 'product_values_varchar',
                    'text' => 'product_values_text',
                    'int' => 'product_values_int',
                    'decimal' => 'product_values_decimal',
                ];

                $targetLockStatus = ($action === 'unlock') ? 1 : 0;
                $relevantAttributes = [];

                // Group by type for batch queries
                $attributesByType = $attributes->groupBy('backend_type');

                foreach ($attributesByType as $type => $attrs) {
                    $tableName = $valueTables[$type] ?? null;
                    if (!$tableName) continue;

                    $attrIds = $attrs->pluck('id')->toArray();
                    if (empty($attrIds)) continue;

                    // ✅ Single batch query for all attributes of this type
                    $records = DB::table($tableName)
                        ->select('attribute_id', 'is_locked', 'region_id')
                        ->where('product_id', $productId)
                        ->whereIn('attribute_id', $attrIds)
                        ->where(function($q) use ($regionId) {
                            $q->where('region_id', $regionId)->orWhere('region_id', 0);
                        })
                        ->get()
                        ->keyBy('attribute_id');

                    // Check each attribute
                    foreach ($attrs as $attr) {
                        $record = $records->get($attr->id);
                        $isLocked = $record ? ($record->is_locked == 1) : false;

                        // Show in dropdown based on action
                        if (($action === 'lock' && !$isLocked) || ($action === 'unlock' && $isLocked)) {
                            $relevantAttributes[] = [
                                'id' => $attr->id,
                                'frontend_label' => $attr->frontend_label
                            ];
                        }
                    }
                }

                return $relevantAttributes;
            });

            return response()->json($result);

        } catch (\Exception $e) {
            \Log::error('Field lock attributes error: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    public function fieldLock(Request $request)
    {
        $request->validate([
            'region_id' => 'required|exists:regions,id',
            'action' => 'required|in:lock,unlock',
            'product_id' => 'required|exists:products,id',
            'selected_attribute_ids' => 'required|array',
            'selected_attribute_ids.*' => 'exists:attributes,id',
            'on_behalf' => 'boolean',
            'on_behalf_user_id' => 'nullable|exists:users,id',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        $regionId = $request->region_id;
        $action = $request->action;
        $productId = $request->product_id;
        $selectedAttrIds = $request->selected_attribute_ids;
        $currentUser = auth()->user();

        DB::beginTransaction();
        try {
            $attributes = Attribute::whereIn('id', $selectedAttrIds)->get();

            $valueTables = [
                'varchar' => 'product_values_varchar',
                'text' => 'product_values_text',
                'int' => 'product_values_int',
                'decimal' => 'product_values_decimal',
            ];

            $lockValue = ($action === 'lock') ? 1 : 0;
            $now = now();

            // Group by backend type
            $attributesByType = $attributes->groupBy('backend_type');

            foreach ($attributesByType as $type => $attrs) {
                $tableName = $valueTables[$type] ?? null;
                if (!$tableName) continue;

                $insertData = [];
                $attrIds = $attrs->pluck('id')->toArray();

                // Check which records exist
                $existingRecords = DB::table($tableName)
                    ->select('attribute_id', 'region_id', 'language_id')
                    ->where('product_id', $productId)
                    ->whereIn('attribute_id', $attrIds)
                    ->get()
                    ->map(function($r) {
                        return $r->attribute_id . '_' . $r->region_id . '_' . $r->language_id;
                    })
                    ->flip();

                foreach ($attrs as $attribute) {
                    $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                    $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;
                    $key = $attribute->id . '_' . $effectiveRegionId . '_' . $effectiveLanguageId;

                    if ($existingRecords->has($key)) {
                        // Update existing
                        DB::table($tableName)
                            ->where('product_id', $productId)
                            ->where('attribute_id', $attribute->id)
                            ->where('region_id', $effectiveRegionId)
                            ->where('language_id', $effectiveLanguageId)
                            ->update([
                                'is_locked' => $lockValue,
                                'updated_at' => $now
                            ]);
                    } else {
                        // Insert new
                        $insertData[] = [
                            'product_id' => $productId,
                            'attribute_id' => $attribute->id,
                            'region_id' => $effectiveRegionId,
                            'language_id' => $effectiveLanguageId,
                            'is_locked' => $lockValue,
                            'value' => null,
                            'updated_at' => $now,
                            'created_at' => $now,
                        ];
                    }
                }

                // Bulk insert
                if (!empty($insertData)) {
                    DB::table($tableName)->insert($insertData);
                }
            }

            // Sync to product_flat
            $this->flatSyncService->syncProductRegion($productId, $regionId);

            // Clear caches
            Cache::forget("field_lock_count_{$regionId}");
            Cache::forget("field_attrs_{$productId}_{$regionId}_lock");
            Cache::forget("field_attrs_{$productId}_{$regionId}_unlock");

            // Log history
            $onBehalfUser = $request->on_behalf ? User::find($request->on_behalf_user_id) : null;

            ProductLockHistory::create([
                'locker_id' => $currentUser->id,
                'on_behalf_of_id' => $onBehalfUser?->id,
                'on_behalf_email' => $onBehalfUser?->email,
                'locked_at' => now(),
                'subject' => $request->subject,
                'message' => $request->message,
                'locked_products' => [$productId],
                'locked_attributes' => $selectedAttrIds,
                'lock_type' => 'attribute-level',
                'region_id' => $regionId,
                'action' => $action,
            ]);

            DB::commit();

            $successMsg = ($action === 'lock')
                ? 'Selected attributes locked successfully.'
                : 'Selected attributes unlocked successfully.';

            return redirect()->route('admin.field-locks.index')->with('success', $successMsg);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Field lock error: ' . $e->getMessage());
            return back()->with('error', 'Operation failed: ' . $e->getMessage());
        }
    }
}
