<?php

namespace App\Exports;

use App\Models\Attribute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Collection;

class ProductsExport implements FromCollection, WithHeadings
{
    private $regionId;
    private $skuSearch;
    private $displayAttributes;

    public function __construct($regionId = null, $skuSearch = '')
    {
        $this->regionId = $regionId;
        $this->skuSearch = $skuSearch;

        // Pre-load display attributes here (available for headings and collection)
        $this->displayAttributes = Cache::remember('display_attributes', 3600, function () {
            return Attribute::where('is_enabled', 1)
                ->where('is_used_in_grid', 1)
                ->orderBy('sort_order')
                ->get(['id', 'code', 'frontend_label', 'backend_type']);
        });
    }

    public function collection()
    {
        // Build query (same as dataTable, but no pagination)
        $query = DB::table('product_flat as pf');

        // Apply filters
        if ($this->regionId) {
            $query->where('pf.region_id', $this->regionId);
        }

        if (!empty($this->skuSearch)) {
            $query->where('pf.sku', 'like', $this->skuSearch . '%');
        }

        // Build select columns
        $selectColumns = ['pf.sku', 'pf.region_id', 'pf.measurement_system'];
        foreach ($this->displayAttributes as $attr) {
            if (Schema::hasColumn('product_flat', $attr->code)) {
                $selectColumns[] = 'pf.' . $attr->code;
            }
        }

        // Fetch all records
        $products = $query->select($selectColumns)
            ->orderBy('pf.sku', 'asc')
            ->get();

        // Process data (similar to dataTable formatting)
        $data = collect();
        foreach ($products as $product) {
            $system = $product->measurement_system ?? 'kg_cm';
            $row = [$product->sku]; // SKU first

            foreach ($this->displayAttributes as $attr) {
                $value = property_exists($product, $attr->code) ? $product->{$attr->code} : null;

                // Apply conversions for dimensions/weight
                if (in_array($attr->code, ['weight', 'length', 'width', 'height']) && $value !== null && $value != 0) {
                    $value = $this->convert($value, $attr->code, $system);
                }

                // Format value
                $formatted = $this->formatValue($value);
                $row[] = $formatted;
            }

            $data->push($row);
        }

        return $data;
    }

    public function headings(): array
    {
        if (!$this->displayAttributes) {
            return ['SKU']; // Fallback if cache fails
        }
        $headings = ['SKU'];
        foreach ($this->displayAttributes as $attr) {
            $headings[] = $attr->frontend_label;
        }
        return $headings;
    }

    private function convert($value, $type, $system)
    {
        if ($value === null || $system === 'kg_cm' || $value == 0) {
            return $value == 0 ? '' : $value;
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

    private function formatValue($value)
    {
        if ($value === null || $value === '' || $value == 0) {
            return '';
        }

        if (is_string($value) && strlen($value) > 28) {
            return substr($value, 0, 28) . '...';
        }

        if (is_numeric($value)) {
            return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        }

        return $value;
    }
}
