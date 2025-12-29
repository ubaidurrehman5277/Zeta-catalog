<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ProductRegionData;
use App\Models\Attribute;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
    ];

    public function regionData()
    {
        return $this->hasOne(ProductRegionData::class)->latest();
    }

    public static function getValueTable($backendType)
    {
        return match ($backendType) {
            'varchar' => 'product_values_varchar',
            'text' => 'product_values_text',
            'int' => 'product_values_int',
            'decimal' => 'product_values_decimal',
            default => null,
        };
    }

    // ✅ Updated: Compute target region_id and language_id based on attribute properties and context
    public static function getAttributeValueFor($productId, Attribute $attribute, $regionId = null, $languageId = 1)
    {
        $table = static::getValueTable($attribute->backend_type);
        if (!$table) {
            return ['value' => null, 'is_locked' => 0];
        }

        // Compute effective IDs based on attribute type
        $targetRegionId = $attribute->is_region_specific ? ($regionId ?? 0) : 0;
        $targetLanguageId = $attribute->is_translatable ? $languageId : 0;

        $result = DB::table($table)
            ->where('product_id', $productId)
            ->where('attribute_id', $attribute->id)
            ->where('region_id', $targetRegionId)
            ->where('language_id', $targetLanguageId)
            ->select('value', 'is_locked')
            ->first();

        return [
            'value' => $result->value ?? null,
            'is_locked' => $result->is_locked ?? 0
        ];
    }

    public static function createWithRegionAndAttributes($sku, $regionId, array $attributesData = [])
    {
        DB::beginTransaction();
        try {
            $product = static::create(['sku' => $sku]);

            DB::table('product_region_data')->insert([
                'product_id' => $product->id,
                'region_id' => $regionId,
                'is_locked' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($attributesData as $attrId => $data) {
                if (empty($data['value'])) {
                    continue;
                }

                $attribute = Attribute::find($attrId);
                if (!$attribute) {
                    continue;
                }

                $table = static::getValueTable($attribute->backend_type);
                if (!$table) {
                    continue;
                }

                // Sanitize and convert encoding for all values to prevent MySQL invalid UTF-8 errors
                $sanitizedValue = static::sanitizeUtf8Value($data['value']);

                // Use 0 for global/non-trans (consistent with import)
                $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                $insertData = [
                    'product_id' => $product->id,
                    'attribute_id' => $attrId,
                    'region_id' => $effectiveRegionId,
                    'language_id' => $effectiveLanguageId,
                    'value' => $sanitizedValue,
                    'is_locked' => $data['is_locked'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                switch ($attribute->backend_type) {
                    case 'int':
                        $insertData['value'] = (int) $insertData['value'];
                        break;
                    case 'decimal':
                        $insertData['value'] = (float) $insertData['value'];
                        break;
                }

                DB::table($table)->insert($insertData);
            }

            DB::commit();
            return $product;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateWithRegionAndAttributes($regionId, array $attributesData = [])
    {
        DB::beginTransaction();
        try {
            DB::table('product_region_data')->updateOrInsert(
                ['product_id' => $this->id, 'region_id' => $regionId],
                [
                    'is_locked' => 0,
                    'updated_at' => now(),
                ]
            );

            $attributeIds = array_keys($attributesData);
            $attributes = Attribute::whereIn('id', $attributeIds)->get();

            foreach ($attributes as $attribute) {
                $attrId = $attribute->id;
                $value = $attributesData[$attrId]['value'] ?? null;
                $isLocked = $attributesData[$attrId]['is_locked'] ?? 0;

                $table = static::getValueTable($attribute->backend_type);
                if (!$table) {
                    continue;
                }

                // Use 0 for global/non-trans (consistent with import)
                $effectiveRegionId = $attribute->is_region_specific ? $regionId : 0;
                $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                if (empty($value)) {
                    DB::table($table)
                        ->where('product_id', $this->id)
                        ->where('attribute_id', $attrId)
                        ->where('region_id', $effectiveRegionId)
                        ->where('language_id', $effectiveLanguageId)
                        ->delete();
                } else {
                    // Sanitize and convert encoding for all values to prevent MySQL invalid UTF-8 errors
                    $sanitizedValue = static::sanitizeUtf8Value($value);

                    $preparedValue = $sanitizedValue;
                    switch ($attribute->backend_type) {
                        case 'int':
                            $preparedValue = (int) $sanitizedValue;
                            break;
                        case 'decimal':
                            $preparedValue = (float) $sanitizedValue;
                            break;
                    }

                    DB::table($table)->updateOrInsert(
                        [
                            'product_id' => $this->id,
                            'attribute_id' => $attrId,
                            'region_id' => $effectiveRegionId,
                            'language_id' => $effectiveLanguageId
                        ],
                        [
                            'value' => $preparedValue,
                            'is_locked' => $isLocked,
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteWithRelations()
    {
        DB::beginTransaction();
        try {
            DB::table('product_region_data')->where('product_id', $this->id)->delete();

            $tables = [
                'product_values_varchar',
                'product_values_text',
                'product_values_int',
                'product_values_decimal',
            ];

            foreach ($tables as $table) {
                DB::table($table)->where('product_id', $this->id)->delete();
            }

            DB::commit();
            return $this->delete();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Sanitize and convert string to valid UTF-8 to prevent MySQL encoding errors.
     * Handles common issues from CSV data (e.g., ISO-8859-1 to UTF-8).
     */
    public static function sanitizeUtf8Value($value)
    {
        if (!is_string($value)) {
            return $value;
        }

        // Replace common invalid sequences (e.g., ?? -> ®, � -> proper char)
        $value = str_replace('??', '®', $value);
        $value = str_replace('�?', '™', $value);  // Adjust based on common patterns

        // Additional cleanup: Strip control chars, etc.
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);

        // Convert encoding if needed - Try specific common encodings instead of 'auto' to avoid detection failure
        if (!mb_check_encoding($value, 'UTF-8')) {
            $encodings = ['UTF-8', 'Windows-1252', 'ISO-8859-1', 'ASCII'];
            foreach ($encodings as $encoding) {
                if ($encoding === 'UTF-8')
                    continue; // Skip if already UTF-8
                $converted = @mb_convert_encoding($value, 'UTF-8', $encoding);
                if ($converted !== false && mb_check_encoding($converted, 'UTF-8')) {
                    $value = $converted;
                    break;
                }
            }
            // Final fallback: Force to UTF-8 and ignore errors
            if (!mb_check_encoding($value, 'UTF-8')) {
                $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8//IGNORE');
            }
        }

        return $value;
    }
    // Relations
    public function media()
    {
        return $this->hasMany(ProductMedia::class);
    }

    public function mediaForRegion($regionId)
    {
        return $this->media()->forRegion($regionId)->with('mediaGallery')->get();
    }

    // Helper: Check if locked for region (reuse existing logic)
    public function isLockedForRegion($regionId)
    {
        return DB::table('product_region_data')
            ->where('product_id', $this->id)
            ->where('region_id', $regionId)
            ->value('is_locked') ?? false;
    }

    public function currentPriceStock()
    {
        return $this->hasMany(CurrentPriceStock::class);
    }

    public function priceStockHistory()
    {
        return $this->hasMany(PriceStockHistory::class);
    }
}
