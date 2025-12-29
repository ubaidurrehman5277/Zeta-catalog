<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\User;
use App\Models\ProductLockHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Log;

class ImportFullLockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;
    protected $regionId;
    protected $action;
    protected $userId;
    protected $requestData;

    public function __construct($filePath, $regionId, $action, $userId, $requestData)
    {
        $this->filePath = $filePath;
        $this->regionId = $regionId;
        $this->action = $action;
        $this->userId = $userId;
        $this->requestData = $requestData;
    }

    public function handle()
    {
        Log::info('Full Lock Job Started', ['filePath' => $this->filePath]);

        $fullFilePath = storage_path('app/' . $this->filePath);
        $extension = pathinfo($fullFilePath, PATHINFO_EXTENSION);

        $processed = 0;
        $errors = [];

        try {
            if ($extension === 'csv') {
                $reader = Reader::createFromPath($fullFilePath, 'r');
                $reader->setHeaderOffset(0);

                foreach ($reader as $record) {
                    $this->processRow($record, $processed, $errors);
                }
            } elseif ($extension === 'xlsx') {
                $spreadsheet = IOFactory::load($fullFilePath);
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();

                // Skip header
                foreach (array_slice($rows, 1) as $row) {
                    $record = array_combine($rows[0], $row);
                    $this->processRow($record, $processed, $errors);
                }
            }

            Log::info("Full Lock Import Job Completed: Processed {$processed}, Errors: " . count($errors));
        } catch (\Exception $e) {
            Log::error('Full Lock Import Job Error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            $errors[] = $e->getMessage();
        }

        Storage::delete($this->filePath);
    }

    private function processRow($record, &$processed, &$errors)
    {
        $sku = trim($record['sku'] ?? '');
        $isLocked = (int) ($record['is_locked'] ?? 0);

        if (empty($sku)) return;

        $product = Product::where('sku', $sku)->first();
        if (!$product) {
            $errors[] = "SKU {$sku} not found";
            return;
        }

        DB::beginTransaction();
        try {
            $attributes = Attribute::where('is_enabled', 1)->get();
            $valueTables = [
                'varchar' => 'product_values_varchar',
                'text' => 'product_values_text',
                'int' => 'product_values_int',
                'decimal' => 'product_values_decimal',
            ];

            foreach ($attributes as $attribute) {
                $tableName = $valueTables[$attribute->backend_type] ?? null;
                if (!$tableName) continue;

                $effectiveRegionId = $attribute->is_region_specific ? $this->regionId : 0;
                $effectiveLanguageId = $attribute->is_translatable ? 1 : 0;

                DB::table($tableName)->updateOrInsert(
                    [
                        'product_id' => $product->id,
                        'attribute_id' => $attribute->id,
                        'region_id' => $effectiveRegionId,
                        'language_id' => $effectiveLanguageId,
                    ],
                    [
                        'is_locked' => $isLocked,
                        'updated_at' => now(),
                    ]
                );
            }

            // Log history
            $onBehalfUser = $this->requestData['on_behalf'] ? User::find($this->requestData['on_behalf_user_id']) : null;
            $historyData = [
                'locker_id' => $this->userId,
                'on_behalf_of_id' => $onBehalfUser?->id,
                'on_behalf_email' => $onBehalfUser?->email,
                'locked_at' => now(),
                'subject' => $this->requestData['subject'],
                'message' => $this->requestData['message'],
                'locked_products' => [$product->id],
                'locked_attributes' => [],
                'lock_type' => 'full',
                'region_id' => $this->regionId,
                'action' => $isLocked ? 'lock' : 'unlock',
            ];
            ProductLockHistory::create($historyData);

            DB::commit();
            $processed++;
        } catch (\Exception $e) {
            DB::rollBack();
            $errors[] = "Error processing SKU {$sku}: " . $e->getMessage();
        }
    }
}
