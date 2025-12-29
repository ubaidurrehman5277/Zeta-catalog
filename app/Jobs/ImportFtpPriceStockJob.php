<?php

namespace App\Jobs;

use App\Models\FeedRegion;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Manufacturer;
use App\Models\Condition;
use App\Models\CurrentPriceStock;
use App\Models\PriceStockHistory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportFtpPriceStockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $feedRegionId;
    protected $vendorName;
    protected $localFilePath;

    public function __construct($feedRegionId, $vendorName, $localFilePath)
    {
        $this->feedRegionId = $feedRegionId;
        $this->vendorName = $vendorName;
        $this->localFilePath = $localFilePath;
    }

    public function handle()
    {
        Log::info("Starting FTP import for Feed Region: {$this->feedRegionId}, Vendor: {$this->vendorName}");

        try {
            $feedRegion = FeedRegion::findOrFail($this->feedRegionId);
            $vendor = Vendor::firstOrCreate(['name' => $this->vendorName]);
            $today = now()->toDateString();

            // Parse CSV file
            $data = $this->parseCsvFile($this->localFilePath);

            DB::beginTransaction();

            $processedCount = 0;
            $errorCount = 0;

            foreach ($data as $row) {
                try {
                    // Get or create manufacturer
                    $manufacturer = Manufacturer::firstOrCreate(
                        ['name' => $row['manufacturer']]
                    );

                    // Get or create condition
                    $condition = Condition::firstOrCreate(
                        ['name' => $row['condition']]
                    );

                    // Get or create product
                    $product = Product::firstOrCreate(
                        [
                            'sku' => $row['sku'],
                            'feed_region_id' => $feedRegion->id,
                        ],
                        [
                            'manufacturer_id' => $manufacturer->id,
                            'title' => $row['title'] ?? null,
                        ]
                    );

                    // Update product if exists
                    if (!$product->wasRecentlyCreated) {
                        $product->update([
                            'manufacturer_id' => $manufacturer->id,
                            'title' => $row['title'] ?? $product->title,
                        ]);
                    }

                    // Update or create current price stock
                    CurrentPriceStock::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'vendor_id' => $vendor->id,
                            'feed_region_id' => $feedRegion->id,
                        ],
                        [
                            'condition_id' => $condition->id,
                            'qty' => $row['qty'],
                            'cost' => $row['cost'] ?? null,
                            'price' => $row['price'],
                            'last_updated' => now(),
                        ]
                    );

                    // Insert into history (avoid duplicates)
                    PriceStockHistory::firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'vendor_id' => $vendor->id,
                            'feed_region_id' => $feedRegion->id,
                            'recorded_date' => $today,
                        ],
                        [
                            'condition_id' => $condition->id,
                            'qty' => $row['qty'],
                            'cost' => $row['cost'] ?? null,
                            'price' => $row['price'],
                            'created_at' => now(),
                        ]
                    );

                    $processedCount++;
                } catch (\Exception $e) {
                    Log::error("Error processing row: " . json_encode($row) . " - " . $e->getMessage());
                    $errorCount++;
                }
            }

            DB::commit();

            Log::info("FTP import completed. Processed: {$processedCount}, Errors: {$errorCount}");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("FTP import failed: " . $e->getMessage());
            throw $e;
        }
    }

    private function parseCsvFile($filePath)
    {
        $data = [];

        if (($handle = fopen($filePath, 'r')) !== false) {
            $header = fgetcsv($handle);

            // Map CSV headers to expected fields
            // Adjust this based on your actual CSV structure
            $headerMap = [
                'sku' => 'sku',
                'partno' => 'sku',
                'part_no' => 'sku',
                'manufacturer' => 'manufacturer',
                'mfg' => 'manufacturer',
                'title' => 'title',
                'description' => 'title',
                'qty' => 'qty',
                'quantity' => 'qty',
                'stock' => 'qty',
                'cost' => 'cost',
                'price' => 'price',
                'condition' => 'condition',
            ];

            $mappedHeader = [];
            foreach ($header as $col) {
                $normalized = strtolower(trim($col));
                $mappedHeader[] = $headerMap[$normalized] ?? $normalized;
            }

            while (($row = fgetcsv($handle)) !== false) {
                $rowData = array_combine($mappedHeader, $row);

                // Validate required fields
                if (isset($rowData['sku']) && isset($rowData['price'])) {
                    $data[] = [
                        'sku' => trim($rowData['sku']),
                        'manufacturer' => trim($rowData['manufacturer'] ?? 'Unknown'),
                        'title' => trim($rowData['title'] ?? ''),
                        'qty' => (int)($rowData['qty'] ?? 0),
                        'cost' => isset($rowData['cost']) ? (float)$rowData['cost'] : null,
                        'price' => (float)$rowData['price'],
                        'condition' => trim($rowData['condition'] ?? 'New'),
                    ];
                }
            }

            fclose($handle);
        }

        return $data;
    }
}
