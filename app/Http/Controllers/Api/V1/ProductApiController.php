<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\Product;
use App\Models\Attribute;

class ProductApiController extends Controller
{
    /**
     * Get authenticated store from request
     */
    private function getAuthenticatedStore(Request $request)
    {
        return $request->attributes->get('store');
    }

    /**
     * 1. Get Product by SKU with images
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProductBySku(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sku' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get authenticated store
        $store = $this->getAuthenticatedStore($request);
        $regionId = $store->region_id;

        $sku = $request->input('sku');

        // Build query with store's region
        $query = DB::table('product_flat as pf')
            ->where('pf.sku', $sku)
            ->where('pf.region_id', $regionId);

        $product = $query->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found in your region',
            ], 404);
        }

        // Format product with images
        $formattedProduct = $this->formatProductWithImages($product, $product->product_id);

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'store' => [
                'name' => $store->name,
                'region' => $store->region?->name,
            ],
            'data' => $formattedProduct,
        ], 200);
    }

    /**
     * 2. Full Sync - Get all products (date-wise)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function fullSync(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'per_page' => 'nullable|integer|min:10|max:500',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get authenticated store
        $store = $this->getAuthenticatedStore($request);
        $regionId = $store->region_id;

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $perPage = $request->input('per_page', 100);

        // Build query with store's region
        $query = DB::table('product_flat as pf')
            ->where('pf.region_id', $regionId);

        // Date filters
        if ($fromDate) {
            $query->where('pf.created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $query->where('pf.created_at', '<=', $toDate . ' 23:59:59');
        }

        // Get paginated results
        $products = $query
            ->orderBy('pf.product_id', 'desc')
            ->paginate($perPage);

        // Format response
        $formattedProducts = $products->map(function ($product) {
            return $this->formatProductWithImages($product, $product->product_id);
        });

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'store' => [
                'name' => $store->name,
                'region' => $store->region?->name,
            ],
            'filters_applied' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'data' => $formattedProducts,
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ]
        ], 200);
    }

    /**
     * 3. Filtered Sync - Advanced filtering with multiple options
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function filteredSync(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // Date filters
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'date_type' => 'nullable|in:created,updated,both,any',

            // Status filters
            'lock_status' => 'nullable|in:locked,unlocked,both',

            // Column selection (comma-separated attribute codes)
            'columns' => 'nullable|string',

            // Search
            'search' => 'nullable|string|max:255',
            'search_fields' => 'nullable|string', // comma-separated fields

            // Sorting
            'sort_by' => 'nullable|string',
            'sort_order' => 'nullable|in:asc,desc',

            // Pagination
            'per_page' => 'nullable|integer|min:10|max:500',
            'page' => 'nullable|integer|min:1',

            // Additional filters
            'sku_prefix' => 'nullable|string|max:50',
            'measurement_system' => 'nullable|in:kg_cm,lbs_inches',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get authenticated store
        $store = $this->getAuthenticatedStore($request);
        $regionId = $store->region_id;

        // Extract parameters
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $dateType = $request->input('date_type', 'any');
        $lockStatus = $request->input('lock_status', 'both');
        $columns = $request->input('columns');
        $search = $request->input('search');
        $searchFields = $request->input('search_fields', 'sku,title');
        $sortBy = $request->input('sort_by', 'product_id');
        $sortOrder = $request->input('sort_order', 'desc');
        $perPage = $request->input('per_page', 100);
        $skuPrefix = $request->input('sku_prefix');
        $measurementSystem = $request->input('measurement_system');

        // Build dynamic select
        $selectColumns = ['pf.product_id', 'pf.sku', 'pf.region_id', 'pf.region_name',
                         'pf.is_locked', 'pf.measurement_system', 'pf.created_at', 'pf.updated_at'];

        if ($columns) {
            $requestedColumns = array_map('trim', explode(',', $columns));
            foreach ($requestedColumns as $col) {
                if (\Schema::hasColumn('product_flat', $col)) {
                    $selectColumns[] = 'pf.' . $col;
                }
            }
        } else {
            // Get all columns if not specified
            $selectColumns = ['pf.*'];
        }

        // Build query with store's region
        $query = DB::table('product_flat as pf')
            ->select($selectColumns)
            ->where('pf.region_id', $regionId);

        // Apply date filters based on date_type
        if ($fromDate || $toDate) {
            $this->applyDateFilters($query, $dateType, $fromDate, $toDate);
        }

        // Apply lock status filter
        if ($lockStatus !== 'both') {
            $query->where('pf.is_locked', $lockStatus === 'locked' ? 1 : 0);
        }

        // Apply SKU prefix filter
        if ($skuPrefix) {
            $query->where('pf.sku', 'like', $skuPrefix . '%');
        }

        // Apply measurement system filter
        if ($measurementSystem) {
            $query->where('pf.measurement_system', $measurementSystem);
        }

        // Apply search filter
        if ($search) {
            $fields = array_map('trim', explode(',', $searchFields));
            $query->where(function ($q) use ($search, $fields) {
                foreach ($fields as $field) {
                    if (\Schema::hasColumn('product_flat', $field)) {
                        $q->orWhere('pf.' . $field, 'like', '%' . $search . '%');
                    }
                }
            });
        }

        // Apply sorting
        if (\Schema::hasColumn('product_flat', $sortBy)) {
            $query->orderBy('pf.' . $sortBy, $sortOrder);
        } else {
            $query->orderBy('pf.product_id', 'desc');
        }

        // Get paginated results
        $products = $query->paginate($perPage);

        // Format response with images
        $formattedProducts = $products->map(function ($product) {
            return $this->formatProductWithImages($product, $product->product_id);
        });

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'store' => [
                'name' => $store->name,
                'region' => $store->region?->name,
            ],
            'filters_applied' => [
                'date_range' => $fromDate || $toDate ? ['from' => $fromDate, 'to' => $toDate, 'type' => $dateType] : null,
                'lock_status' => $lockStatus,
                'search' => $search,
                'sku_prefix' => $skuPrefix,
                'measurement_system' => $measurementSystem,
            ],
            'data' => $formattedProducts,
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ]
        ], 200);
    }

    /**
     * Additional: Search products
     */
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|max:255',
            'fields' => 'nullable|string',
            'per_page' => 'nullable|integer|min:10|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get authenticated store
        $store = $this->getAuthenticatedStore($request);
        $regionId = $store->region_id;

        $search = $request->input('q');
        $fields = $request->input('fields', 'sku,title,description');
        $perPage = $request->input('per_page', 20);

        $searchFields = array_map('trim', explode(',', $fields));

        $query = DB::table('product_flat as pf')
            ->where('pf.region_id', $regionId)
            ->where(function ($q) use ($search, $searchFields) {
                foreach ($searchFields as $field) {
                    if (\Schema::hasColumn('product_flat', $field)) {
                        $q->orWhere('pf.' . $field, 'like', '%' . $search . '%');
                    }
                }
            });

        $products = $query->paginate($perPage);

        $formattedProducts = $products->map(function ($product) {
            return $this->formatProductWithImages($product, $product->product_id);
        });

        return response()->json([
            'success' => true,
            'message' => 'Search completed',
            'store' => [
                'name' => $store->name,
                'region' => $store->region?->name,
            ],
            'data' => $formattedProducts,
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ]
        ], 200);
    }

    /**
     * Additional: Get statistics
     */
    public function stats(Request $request)
    {
        // Get authenticated store
        $store = $this->getAuthenticatedStore($request);
        $regionId = $store->region_id;

        $query = DB::table('product_flat as pf')
            ->where('pf.region_id', $regionId);

        $total = $query->count();
        $locked = (clone $query)->where('is_locked', 1)->count();
        $unlocked = $total - $locked;

        return response()->json([
            'success' => true,
            'store' => [
                'name' => $store->name,
                'region' => $store->region?->name,
            ],
            'data' => [
                'total_products' => $total,
                'locked_products' => $locked,
                'unlocked_products' => $unlocked,
                'region' => [
                    'id' => $regionId,
                    'name' => $store->region?->name,
                ],
            ]
        ], 200);
    }

    /**
     * Helper: Apply date filters based on type
     */
    private function applyDateFilters($query, $dateType, $fromDate, $toDate)
    {
        switch ($dateType) {
            case 'created':
                if ($fromDate) {
                    $query->where('pf.created_at', '>=', $fromDate);
                }
                if ($toDate) {
                    $query->where('pf.created_at', '<=', $toDate . ' 23:59:59');
                }
                break;

            case 'updated':
                if ($fromDate) {
                    $query->where('pf.updated_at', '>=', $fromDate);
                }
                if ($toDate) {
                    $query->where('pf.updated_at', '<=', $toDate . ' 23:59:59');
                }
                // Exclude records where created_at = updated_at (newly created)
                $query->whereColumn('pf.created_at', '!=', 'pf.updated_at');
                break;

            case 'both':
                if ($fromDate || $toDate) {
                    $query->where(function ($q) use ($fromDate, $toDate) {
                        $q->where(function ($subQ) use ($fromDate, $toDate) {
                            if ($fromDate) {
                                $subQ->where('pf.created_at', '>=', $fromDate);
                            }
                            if ($toDate) {
                                $subQ->where('pf.created_at', '<=', $toDate . ' 23:59:59');
                            }
                        })->orWhere(function ($subQ) use ($fromDate, $toDate) {
                            if ($fromDate) {
                                $subQ->where('pf.updated_at', '>=', $fromDate);
                            }
                            if ($toDate) {
                                $subQ->where('pf.updated_at', '<=', $toDate . ' 23:59:59');
                            }
                        });
                    });
                }
                break;

            case 'any':
            default:
                if ($fromDate) {
                    $query->where(function ($q) use ($fromDate) {
                        $q->where('pf.created_at', '>=', $fromDate)
                          ->orWhere('pf.updated_at', '>=', $fromDate);
                    });
                }
                if ($toDate) {
                    $query->where(function ($q) use ($toDate) {
                        $q->where('pf.created_at', '<=', $toDate . ' 23:59:59')
                          ->orWhere('pf.updated_at', '<=', $toDate . ' 23:59:59');
                    });
                }
                break;
        }
    }

    /**
     * Helper: Format product with images
     */
    private function formatProductWithImages($product, $productId)
    {
        // Get images for this product and region
        $images = DB::table('product_media as pm')
            ->join('media_gallery as mg', 'pm.media_gallery_id', '=', 'mg.id')
            ->where('pm.product_id', $productId)
            ->where('pm.region_id', $product->region_id)
            ->select('mg.file_path', 'pm.is_canonical', 'pm.source_url', 'pm.media_status')
            ->orderBy('pm.is_canonical', 'desc')
            ->orderBy('pm.created_at', 'asc')
            ->get();

        // Convert product to array
        $productArray = (array) $product;

        // Add images
        $productArray['images'] = $images->map(function ($img) {
            return [
                'url' => Storage::url($img->file_path),
                'path' => $img->file_path,
                'is_primary' => (bool) $img->is_canonical,
                'source_url' => $img->source_url,
                'status' => $img->media_status,
            ];
        })->toArray();

        // Add primary image separately for convenience
        $primaryImage = $images->firstWhere('is_canonical', 1) ?? $images->first();
        $productArray['primary_image'] = $primaryImage ? Storage::url($primaryImage->file_path) : null;

        return $productArray;
    }
}
