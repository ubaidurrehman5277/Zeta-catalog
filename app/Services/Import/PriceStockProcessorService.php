<?php

namespace App\Services\Import;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\Manufacturer;
use App\Models\Condition;
use App\Models\CurrentPriceStock;
use App\Models\PriceStockHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Carbon\Carbon;

class PriceStockProcessorService
{
    protected $priceStockRegionId;

    public function setContext(int $priceStockRegionId)
    {
        $this->priceStockRegionId = $priceStockRegionId;
    }

    public function parseFile(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray();

        if (count($rows) < 2) return [];

        $headers = array_map(fn($h) => strtolower(trim(str_replace([' ', '-'], '_', $h))), $rows[0]);
        $data = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = array_combine($headers, $rows[$i] ?? []);

            $sku = trim($row['sku'] ?? $row['partno'] ?? $row['part_no'] ?? '');
            $vendor = trim($row['vendor'] ?? 'Unknown');
            $manufacturer = trim($row['manufacturer'] ?? $row['mfg'] ?? 'Unknown');
            $condition = trim($row['condition'] ?? 'New');
            $qty = (int)($row['qty'] ?? $row['quantity'] ?? $row['stock'] ?? 0);
            $cost = isset($row['cost']) ? (float)$row['cost'] : null;
            $price = (float)($row['price'] ?? 0);

            if (empty($sku) || $price <= 0) continue;

            $data[] = compact('sku', 'vendor', 'manufacturer', 'condition', 'qty', 'cost', 'price');
        }

        return $data;
    }

    public function processData(array $data, array &$stats)
    {
        $now = Carbon::now();
        $recordedDate = $now->toDateString();

        foreach (array_chunk($data, 500) as $chunk) {
            DB::transaction(function () use ($chunk, $recordedDate, $now, &$stats) {
                foreach ($chunk as $row) {
                    try {
                        $vendor = Vendor::firstOrCreate(['name' => $row['vendor']]);
                        $manufacturer = Manufacturer::firstOrCreate(['name' => $row['manufacturer']]);
                        $condition = Condition::firstOrCreate(['name' => $row['condition']]);

                        $product = Product::updateOrCreate(
                            ['sku' => $row['sku']],
                            ['manufacturer_id' => $manufacturer->id]
                        );

                        CurrentPriceStock::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'price_stock_region_id' => $this->priceStockRegionId,
                                'vendor_id' => $vendor->id,
                            ],
                            [
                                'manufacturer_id' => $manufacturer->id,
                                'condition_id' => $condition->id,
                                'qty' => $row['qty'],
                                'cost' => $row['cost'],
                                'price' => $row['price'],
                                'last_updated' => $now,
                            ]
                        );

                        PriceStockHistory::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'price_stock_region_id' => $this->priceStockRegionId,
                                'vendor_id' => $vendor->id,
                                'recorded_date' => $recordedDate,
                            ],
                            [
                                'manufacturer_id' => $manufacturer->id,
                                'condition_id' => $condition->id,
                                'qty' => $row['qty'],
                                'cost' => $row['cost'],
                                'price' => $row['price'],
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]
                        );

                        $stats['processed']++;
                    } catch (\Exception $e) {
                        $stats['errors'][] = "Row error (SKU: {$row['sku']}): " . $e->getMessage();
                        Log::error('Price/stock row error', ['row' => $row, 'error' => $e->getMessage()]);
                    }
                }
            });
        }
    }
}
