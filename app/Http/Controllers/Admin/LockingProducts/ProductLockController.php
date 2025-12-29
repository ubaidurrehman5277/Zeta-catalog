<?php

namespace App\Http\Controllers\Admin\LockingProducts;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Region;
use App\Models\ProductLockHistory;
use App\Services\Import\LockProcessorService;
use App\Services\ProductFlatSyncService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ProductLockController extends Controller
{
    protected $lockProcessor;
    protected $flatSyncService;

    public function __construct(
        LockProcessorService $lockProcessor,
        ProductFlatSyncService $flatSyncService
    ) {
        $this->lockProcessor = $lockProcessor;
        $this->flatSyncService = $flatSyncService;
    }

    /**
     * Show full lock form
     */
    public function fullIndex()
    {
        $regions = Region::where('status', 1)->get();
        return view('admin.locking-products.full', compact('regions'));
    }

    /**
     * DataTable endpoint for products (server-side processing)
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
            // Base query on product_flat
            $query = DB::table('product_flat as pf')
                ->where('pf.region_id', $regionId)
                ->select('pf.product_id as id', 'pf.sku', 'pf.is_locked');

            // Filter by lock status
            if ($action === 'lock') {
                $query->where('pf.is_locked', 0);
            } else {
                $query->where('pf.is_locked', 1);
            }

            // Apply search
            if (!empty($search)) {
                $query->where('pf.sku', 'like', '%' . $search . '%');
            }

            // Count queries
            $totalRecords = DB::table('product_flat')
                ->where('region_id', $regionId)
                ->where('is_locked', $action === 'lock' ? 0 : 1)
                ->count();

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
                    'sku' => htmlspecialchars($product->sku),
                    'checkbox' => '<input type="checkbox" class="product-checkbox h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded" data-id="' . $product->id . '" data-sku="' . htmlspecialchars($product->sku) . '">'
                ];
            }

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            \Log::error('Product lock datatable error: ' . $e->getMessage());
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Full lock/unlock (now using LockProcessorService)
     */
    public function fullLock(Request $request)
    {
        $request->validate([
            'region_id' => 'required|exists:regions,id',
            'action' => 'required|in:lock,unlock',
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'on_behalf' => 'boolean',
            'on_behalf_user_id' => 'nullable|exists:users,id',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        try {
            $options = $request->only(['on_behalf', 'on_behalf_user_id', 'subject', 'message']);

            // Use LockProcessorService for lock operation
            $result = $this->lockProcessor->lockProducts(
                $request->product_ids,
                $request->region_id,
                $request->action,
                auth()->id(),
                $options
            );

            if (!$result['success']) {
                return back()->with('error', $result['message']);
            }

            // Sync to flat table (redundant now, but kept for safety)
            // LockProcessorService already updates product_flat

            return redirect()->route('admin.product-locks.full')
                ->with('success', $result['message']);

        } catch (\Exception $e) {
            \Log::error('Product lock error: ' . $e->getMessage());
            return back()->with('error', 'Operation failed: ' . $e->getMessage());
        }
    }

    /**
     * Get lock statistics for a region
     */
    public function getLockStats($regionId)
    {
        $cacheKey = "product_lock_stats_{$regionId}";

        return Cache::remember($cacheKey, 300, function () use ($regionId) {
            $total = DB::table('product_flat')
                ->where('region_id', $regionId)
                ->count();

            $locked = DB::table('product_flat')
                ->where('region_id', $regionId)
                ->where('is_locked', 1)
                ->count();

            $unlocked = $total - $locked;

            return response()->json([
                'total' => $total,
                'locked' => $locked,
                'unlocked' => $unlocked
            ]);
        });
    }

    /**
     * Lock history index
     */
    public function historyIndex(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $allowed = [10, 25, 50, 100, 500];
        if (!in_array($perPage, $allowed)) {
            $perPage = 10;
        }

        $histories = ProductLockHistory::where('action', 'lock')
            ->with(['locker', 'onBehalfUser', 'region'])
            ->latest()
            ->paginate($perPage);

        return view('admin.history-logs.product-locks.history', compact('histories', 'perPage'));
    }

    /**
     * Unlock history index
     */
    public function unlockHistoryIndex(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $allowed = [10, 25, 50, 100, 500];
        if (!in_array($perPage, $allowed)) {
            $perPage = 10;
        }

        $histories = ProductLockHistory::where('action', 'unlock')
            ->with(['locker', 'onBehalfUser', 'region'])
            ->latest()
            ->paginate($perPage);

        return view('admin.history-logs.product-locks.unlock-history', compact('histories', 'perPage'));
    }

    /**
     * Show lock history details
     */
    public function showHistory($id)
    {
        $history = ProductLockHistory::with(['locker', 'onBehalfUser', 'region'])->findOrFail($id);
        return view('admin.history-logs.product-locks.history-show', compact('history'));
    }

    /**
     * Regionwise lock index
     */
    public function regionwiseIndex()
    {
        $regions = Region::where('status', 1)->get();
        $attributes = \App\Models\Attribute::where('is_enabled', 1)->get();
        return view('admin.product-locks.regionwise', compact('regions', 'attributes'));
    }

    /**
     * Get products for regionwise locking
     */
    public function regionwiseProducts(Request $request)
    {
        $request->validate([
            'region_ids' => 'required|array',
            'region_ids.*' => 'exists:regions,id',
        ]);

        $regionIds = $request->region_ids;

        $products = DB::table('product_flat as pf')
            ->whereIn('pf.region_id', $regionIds)
            ->select('pf.product_id as id', 'pf.sku', 'pf.region_name')
            ->orderBy('pf.sku')
            ->get();

        return response()->json($products);
    }

    /**
     * Apply regionwise lock
     */
    public function regionwiseLock(Request $request)
    {
        $request->validate([
            'region_ids' => 'required|array',
            'region_ids.*' => 'exists:regions,id',
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id',
            'selected_attribute_ids' => 'required|array',
            'selected_attribute_ids.*' => 'exists:attributes,id',
        ]);

        $regionIds = $request->region_ids;
        $productIds = $request->product_ids;
        $selectedAttrIds = $request->selected_attribute_ids;
        $allAttrIds = \App\Models\Attribute::where('is_enabled', 1)->pluck('id')->toArray();

        DB::beginTransaction();
        try {
            // Unlock all attributes first
            foreach ($productIds as $productId) {
                foreach ($allAttrIds as $attrId) {
                    foreach ($regionIds as $regionId) {
                        $attribute = \App\Models\Attribute::find($attrId);
                        if (!$attribute) continue;

                        $tableName = $this->getAttributeTableFromId($attrId);
                        if (!$tableName) continue;

                        $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                        $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                        DB::table($tableName)
                            ->where('product_id', $productId)
                            ->where('attribute_id', $attrId)
                            ->where('region_id', $effectiveRegionId)
                            ->where('language_id', $effectiveLanguageId)
                            ->update(['is_locked' => 0, 'updated_at' => now()]);
                    }
                }
            }

            // Lock selected attributes
            foreach ($productIds as $productId) {
                foreach ($selectedAttrIds as $attrId) {
                    foreach ($regionIds as $regionId) {
                        $attribute = \App\Models\Attribute::find($attrId);
                        if (!$attribute) continue;

                        $tableName = $this->getAttributeTableFromId($attrId);
                        if (!$tableName) continue;

                        $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                        $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                        DB::table($tableName)->updateOrInsert(
                            [
                                'product_id' => $productId,
                                'attribute_id' => $attrId,
                                'region_id' => $effectiveRegionId,
                                'language_id' => $effectiveLanguageId,
                            ],
                            [
                                'is_locked' => 1,
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            }

            // Sync flat tables for all regions
            foreach ($regionIds as $regionId) {
                $this->flatSyncService->syncAfterImport($productIds, $regionId);
            }

            DB::commit();

            return redirect()->route('admin.product-locks.regionwise')
                ->with('success', 'Regionwise locking applied successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Operation failed: ' . $e->getMessage());
        }
    }

    /**
     * Get attribute table from attribute ID
     */
    private function getAttributeTableFromId($attrId)
    {
        $attribute = \App\Models\Attribute::find($attrId);
        if (!$attribute) return null;

        return match($attribute->backend_type) {
            'varchar' => 'product_values_varchar',
            'text' => 'product_values_text',
            'int' => 'product_values_int',
            'decimal' => 'product_values_decimal',
            default => null,
        };
    }
}
