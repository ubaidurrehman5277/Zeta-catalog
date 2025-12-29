<?php

namespace App\Http\Controllers\Admin\ProductsAndStock;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use League\Csv\Writer;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\Region;
use App\Models\Language; // Add if needed
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportExportController extends Controller
{

    public function index()
    {
        $attributes = Attribute::all();
        $regions = Region::where('status', 1)->get();

        return view('admin.import-export.index', compact('attributes', 'regions'));
    }

    public function exportTemplate(Request $request)
    {
        $attributes = Attribute::all();

        $csv = Writer::createFromPath('php://temp', 'w+');
        $headers = ['sku', ...$attributes->pluck('frontend_label')->toArray()];
        $csv->insertOne($headers);

        // Sample row
        $sampleRow = ['SAMPLE-SKU-001', ...array_fill(0, $attributes->count(), 'Sample Value')];
        $csv->insertOne($sampleRow);

        return response()->streamDownload(function () use ($csv) {
            echo $csv->toString();
        }, 'products_import_template.csv');
    }

    public function exportProducts(Request $request)
    {
        $request->validate([
            'region_id' => 'required|exists:regions,id',
            'export_type' => 'required|in:full_product,filter_base',
            'lock_status' => 'required_if:export_type,full_product|in:all,locked,unlocked',
            'attributes' => 'required_if:export_type,filter_base|array|min:1',
            'attributes.*' => 'exists:attributes,id',
            'field_lock_status.*' => 'sometimes|in:all,locked,unlocked',
        ]);

        $regionId = $request->input('region_id');
        $region = Region::find($regionId);
        if (!$region || !$region->status) {
            throw ValidationException::withMessages(['region_id' => 'Selected region is invalid or inactive.']);
        }

        $measurementSystem = $region->measurement_system;

        $allAttributes = Attribute::all();
        $exportType = $request->input('export_type');

        // Base query for products in the selected region
        $productsQuery = DB::table('products as p')
            ->join('product_region_data as prd', 'p.id', '=', 'prd.product_id')
            ->join('data_regions as r', 'prd.region_id', '=', 'r.id')
            ->where('prd.region_id', $regionId)
            ->select('p.id', 'p.sku', 'r.name as region_name', 'prd.region_id');

        if ($exportType === 'full_product') {
            $lockStatus = $request->input('lock_status', 'all');
            if ($lockStatus !== 'all') {
                $lockVal = $lockStatus === 'locked' ? 1 : 0;
                $productsQuery->where('prd.is_locked', $lockVal);
            }
            $headerLabels = ['sku', 'region_name', ...$allAttributes->pluck('frontend_label')->toArray()];
            $attrCollection = $allAttributes;
        } elseif ($exportType === 'filter_base') {
            $selectedAttrIds = $request->input('attributes', []);
            $fieldLockStatuses = $request->input('field_lock_status', []); // attr_id => status

            if (empty($selectedAttrIds)) {
                throw ValidationException::withMessages(['attributes' => 'At least one attribute must be selected.']);
            }

            $selectedAttributes = Attribute::whereIn('id', $selectedAttrIds)->get();

            if ($selectedAttributes->count() !== count($selectedAttrIds)) {
                throw ValidationException::withMessages(['attributes' => 'One or more selected attributes do not exist.']);
            }

            // Filter products that have values for ALL selected attributes (with per-attribute lock status)
            foreach ($selectedAttributes as $attr) {
                $attrLockStatus = $fieldLockStatuses[$attr->id] ?? 'all';
                $productsQuery->whereExists(function ($query) use ($attr, $regionId, $attrLockStatus) {
                    $table = Product::getValueTable($attr->backend_type);
                    if (!$table) {
                        return;
                    }
                    $query->select(DB::raw(1))
                        ->from($table . ' as pv')
                        ->whereColumn('pv.product_id', 'p.id')
                        ->where('pv.attribute_id', $attr->id)
                        ->where('pv.region_id', $attr->is_region_specific ? $regionId : 0)
                        ->where('pv.language_id', $attr->is_translatable ? 1 : 0);

                    if ($attrLockStatus !== 'all') {
                        $lockVal = $attrLockStatus === 'locked' ? 1 : 0;
                        $query->where('pv.is_locked', $lockVal);
                    }
                });
            }

            $headerLabels = ['sku', 'region_name', ...$selectedAttributes->pluck('frontend_label')->toArray()];
            $attrCollection = $selectedAttributes;
        }

        $csv = Writer::createFromPath('php://temp', 'w+');
        $csv->insertOne($headerLabels);

        $products = $productsQuery->get();

        // Convertible attributes
        $convertibleAttributes = ['weight', 'length', 'width', 'height', 'depth', 'diameter'];

        // Convert export value to output system
        $convertToOutput = function($value, $code, $system) {
            if ($system === 'kg_cm' || $value === '') {
                return $value;
            }
            $isWeight = $code === 'weight';
            if ($isWeight) {
                return round((float) $value * 2.20462, 4); // kg to lbs
            } else {
                return round((float) $value / 2.54, 4); // cm to inches
            }
        };

        foreach ($products as $product) {
            $values = [];
            foreach ($attrCollection as $attribute) {
                $effRegionId = $attribute->is_region_specific ? $product->region_id : 0;
                $valueData = Product::getAttributeValueFor($product->id, $attribute, $effRegionId, 1); // English (method handles non-trans)
                $rawValue = $valueData['value'] ?? '';
                $code = strtolower($attribute->code); // Assume code is the column key
                $convertedValue = $convertToOutput($rawValue, $code, $measurementSystem);
                $values[] = $convertedValue;
            }

            $row = array_merge([$product->sku, $product->region_name], $values);
            $csv->insertOne($row);
        }

        $filename = 'products_export_' . $exportType . '_' . str_replace(' ', '_', $region->name) . '_' . now()->format('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv->toString();
        }, $filename);
    }
    public function import(Request $request)
    {
        $request->validate([
            'region_id' => 'required|exists:regions,id',
            'csv_file' => 'required|file|mimes:csv,txt|max:131072', // 128MB
            'measurement_system' => 'sometimes|in:kg_cm,lbs_inches',
        ]);

        $regionId = $request->region_id;
        $region = Region::find($regionId);
        if (!$region || !$region->status) {
            throw ValidationException::withMessages(['region_id' => 'Selected region is invalid or inactive.']);
        }

        $measurementSystem = $request->input('measurement_system', $region->measurement_system);

        $file = $request->file('csv_file');
        $csv = Reader::createFromPath($file->getRealPath(), 'r');
        $csv->setHeaderOffset(0);

        $header = $csv->getHeader();
        $attributes = Attribute::all();
        $expectedHeaders = array_merge(['sku'], $attributes->pluck('frontend_label')->toArray());

        $missingHeaders = array_diff($expectedHeaders, $header);
        if (!empty($missingHeaders)) {
            throw ValidationException::withMessages([
                'csv_file' => 'CSV headers do not match. Missing: ' . implode(', ', $missingHeaders),
            ]);
        }

        // Preloading
        $englishLangId = 1; // Assume exists; validate if needed: Language::findOrFail(1)->id;
        $productMap = Product::pluck('id', 'sku')->toArray();
        $prdMap = []; // product_id_regionId → ['is_locked' => bool]
        $valueMapsByAttr = []; // attr_id → [productId_attrId_region_lang → ['is_locked' => bool, 'value' => str]]
        foreach ($attributes as $attr) {
            $table = Product::getValueTable($attr->backend_type);
            if ($table) {
                $valueMapsByAttr[$attr->id] = [];
                $preloadRegion = $attr->is_region_specific ? $regionId : null;
                $cursor = DB::table($table)
                    ->select('product_id', 'attribute_id', 'region_id', 'language_id', 'is_locked', 'value')
                    ->where('language_id', $englishLangId)
                    ->where('attribute_id', $attr->id);
                if ($preloadRegion !== null) {
                    $cursor->where('region_id', $preloadRegion);
                } else {
                    $cursor->whereNull('region_id');
                }
                $cursor = $cursor->cursor();
                foreach ($cursor as $row) {
                    $regionStr = $row->region_id ?? 'NULL';
                    $key = $row->product_id . '_' . $row->attribute_id . '_' . $regionStr . '_' . $row->language_id;
                    $valueMapsByAttr[$attr->id][$key] = ['is_locked' => $row->is_locked, 'value' => $row->value];
                }
            }
        }
        $prdCursor = DB::table('product_region_data')
            ->select('product_id', 'region_id', 'is_locked')
            ->where('region_id', $regionId)
            ->cursor();
        foreach ($prdCursor as $row) {
            $key = $row->product_id . '_' . $row->region_id;
            $prdMap[$key] = ['is_locked' => $row->is_locked];
        }

        $stats = [
            'createdProducts' => 0,
            'createdPrds' => 0,
            'createdFields' => 0,
            'updatedFields' => 0,
            'skippedLockedProducts' => 0,
            'skippedLockedFields' => 0,
            'skippedPlaceholders' => 0,
            'skippedDupes' => 0, // NEW: Track dupe SKUs in CSV
            'errors' => [],
            'processedRows' => 0,
        ];

        $newProductSkus = []; // For batch create (unique)
        $newSkusSeen = []; // NEW: Dedupe new SKUs
        $allSkusSeen = []; // NEW: Optional: Skip dupe rows entirely (last wins if not)
        $pendingPrdBySku = []; // sku => insert data
        $pendingValuesBySku = []; // sku => [table => [insert1, insert2, ...]]
        $fieldUpdatesByTable = []; // table → array of ['where' => [...], 'set' => [...]]

        // Convertible attributes
        $convertibleAttributes = ['weight', 'length', 'width', 'height', 'depth', 'diameter'];

        // Convert import value to internal (KG/CM)
        $convertImportValue = function($value, $code, $system) {
            if ($system === 'kg_cm') {
                return $value;
            }
            $isWeight = $code === 'weight';
            if ($isWeight) {
                return round((float) $value / 2.20462, 4); // lbs to kg
            } else {
                return round((float) $value * 2.54, 4); // inches to cm
            }
        };

        $rowNumber = 0;
        DB::beginTransaction();
        try {
            foreach ($csv->getRecords() as $record) {
                $rowNumber++;
                $sku = trim($record['sku'] ?? '');
                if (empty($sku) || str_starts_with($sku, 'SAMPLE-')) {
                    $stats['skippedPlaceholders']++;
                    continue;
                }

                // NEW: Skip dupe SKUs in CSV (process only once per SKU; first row wins for fields)
                if (isset($allSkusSeen[$sku])) {
                    $stats['skippedDupes']++;
                    continue;
                }
                $allSkusSeen[$sku] = true;

                $stats['processedRows']++;
                $productId = $productMap[$sku] ?? null;
                $isNewProduct = !$productId;

                if ($isNewProduct) {
                    if (isset($newSkusSeen[$sku])) { // NEW: Already queued for create
                        $stats['skippedDupes']++;
                        continue;
                    }
                    $newSkusSeen[$sku] = true;
                    $newProductSkus[] = $sku;
                }

                $productIdForProcessing = $productId ?? $sku; // Use SKU as temp for new

                // PRD check only for existing products
                $comboKey = $productIdForProcessing . '_' . $regionId;
                $prdInfo = $prdMap[$comboKey] ?? null;
                $isNewPrd = !$prdInfo;

                $skipProduct = $prdInfo && $prdInfo['is_locked'];

                if ($skipProduct) {
                    $stats['skippedLockedProducts']++;
                    $stats['errors'][] = "Row {$rowNumber}: SKU '{$sku}' locked for region '{$region->name}' - skipped.";
                    continue;
                }

                // Collect PRD if new
                if ($isNewPrd) {
                    $pendingPrdBySku[$sku] = [
                        'product_id' => $productId, // real or null for new
                        'region_id' => $regionId,
                        'is_locked' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $stats['createdPrds']++; // Pre-count
                    if ($productId) {
                        $prdMap[$comboKey] = ['is_locked' => false]; // Mark as now existing (for existing product new PRD)
                    }
                }

                // Process fields
                foreach ($attributes as $attr) {
                    $label = $attr->frontend_label;
                    $value = trim($record[$label] ?? '');
                    if (empty($value))
                        continue;

                    $sanitizedValue = Product::sanitizeUtf8Value($value);
                    $preparedValue = $sanitizedValue;
                    switch ($attr->backend_type) {
                        case 'int':
                            $preparedValue = (int) $preparedValue;
                            break;
                        case 'decimal':
                            $preparedValue = (float) $preparedValue;
                            break;
                    }

                    // Apply conversion for import if applicable
                    $code = strtolower($attr->code); // Assume code is the column key
                    if (in_array($code, $convertibleAttributes) && $attr->backend_type === 'decimal') {
                        $preparedValue = $convertImportValue($preparedValue, $code, $measurementSystem);
                    }

                    $table = Product::getValueTable($attr->backend_type);
                    if (!$table)
                        continue;

                    $effectiveRegionId = $attr->is_region_specific ? $regionId : null;
                    $effectiveRegionStr = $effectiveRegionId ?? 'NULL';
                    $attrKey = $productIdForProcessing . '_' . $attr->id . '_' . $effectiveRegionStr . '_' . $englishLangId;
                    $fieldInfo = $valueMapsByAttr[$attr->id][$attrKey] ?? null;

                    if (!$fieldInfo) {
                        // New field - collect per SKU
                        if (!isset($pendingValuesBySku[$sku])) {
                            $pendingValuesBySku[$sku] = [];
                        }
                        if (!isset($pendingValuesBySku[$sku][$table])) {
                            $pendingValuesBySku[$sku][$table] = [];
                        }
                        $pendingValuesBySku[$sku][$table][] = [
                            'product_id' => $productId, // real or null for new
                            'attribute_id' => $attr->id,
                            'region_id' => $effectiveRegionId,
                            'language_id' => $englishLangId,
                            'value' => $preparedValue,
                            'is_locked' => false,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $stats['createdFields']++;
                    } else {
                        if ($fieldInfo['is_locked']) {
                            $stats['skippedLockedFields']++;
                            $stats['errors'][] = "Row {$rowNumber}: Field '{$label}' locked for SKU '{$sku}' - skipped.";
                            continue;
                        }
                        // Update unlocked field (preserve lock) - only for existing products
                        if (!isset($fieldUpdatesByTable[$table])) {
                            $fieldUpdatesByTable[$table] = [];
                        }
                        $fieldUpdatesByTable[$table][] = [
                            'where' => [
                                'product_id' => $productId, // real, since field exists
                                'attribute_id' => $attr->id,
                                'region_id' => $effectiveRegionId,
                                'language_id' => $englishLangId,
                            ],
                            'set' => [
                                'value' => $preparedValue,
                                'is_locked' => $fieldInfo['is_locked'], // Preserve
                                'updated_at' => now(),
                                'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                            ],
                        ];
                        $stats['updatedFields']++;
                    }
                }
            }

            // Batch create new products
            $newProductIds = [];
            if (!empty($newProductSkus)) {
                $now = now();
                $productInserts = array_map(function ($sku) use ($now) {
                    return [
                        'sku' => $sku,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }, $newProductSkus);

                DB::table('products')->insert($productInserts);

                // Fetch real IDs
                $newProductIds = DB::table('products')
                    ->whereIn('sku', $newProductSkus)
                    ->pluck('id', 'sku')
                    ->toArray();

                // Update global map
                foreach ($newProductIds as $sku => $id) {
                    $productMap[$sku] = $id;
                }

                $stats['createdProducts'] += count($newProductSkus);
            }

            // Now process pending PRDs
            $newPrdInserts = [];
            if (!empty($pendingPrdBySku)) {
                foreach ($pendingPrdBySku as $sku => $insert) {
                    $insert['product_id'] = $productMap[$sku];
                    $newPrdInserts[] = $insert;
                }
                DB::table('product_region_data')->insert($newPrdInserts);
            }

            // Now process pending value inserts
            $newValueInsertsByTable = [];
            if (!empty($pendingValuesBySku)) {
                foreach ($pendingValuesBySku as $sku => $tableData) {
                    $realProductId = $productMap[$sku];
                    foreach ($tableData as $table => $inserts) {
                        if (!isset($newValueInsertsByTable[$table])) {
                            $newValueInsertsByTable[$table] = [];
                        }
                        foreach ($inserts as $ins) {
                            $ins['product_id'] = $realProductId;
                            $newValueInsertsByTable[$table][] = $ins;
                        }
                    }
                }
                foreach ($newValueInsertsByTable as $table => $inserts) {
                    if (!empty($inserts)) {
                        DB::table($table)->insert($inserts);
                    }
                }
            }

            // Bulk updates (loop updateOrInsert for simplicity/safety)
            foreach ($fieldUpdatesByTable as $table => $updates) {
                foreach ($updates as $update) {
                    DB::table($table)->updateOrInsert(
                        $update['where'],
                        $update['set']
                    );
                }
            }

            DB::commit();

            // Report (added dupe stat)
            $msg = "Import completed. Created {$stats['createdProducts']} products, {$stats['createdPrds']} PRDs, {$stats['createdFields']} fields, updated {$stats['updatedFields']} fields out of {$stats['processedRows']} rows.";
            if ($stats['skippedLockedProducts'] || $stats['skippedLockedFields']) {
                $msg .= " Skipped {$stats['skippedLockedProducts']} locked products, {$stats['skippedLockedFields']} locked fields.";
            }
            if ($stats['skippedDupes'] > 0) {
                $msg .= " Skipped {$stats['skippedDupes']} duplicate SKUs in CSV.";
            }
            if (!empty($stats['errors'])) {
                $msg .= " See logs for details.";
                Log::info('Import errors', $stats['errors']);
            }
            return redirect()->route('admin.import-export.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->withInput()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
