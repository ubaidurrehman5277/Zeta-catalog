<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Attribute;
use App\Models\Language;
use App\Services\Import\FileHandlerService;
use App\Services\Import\CsvParserService;
use App\Services\Import\ProductProcessorService;
use App\Services\Import\ImportHistoryService;
use App\Services\ProductFlatSyncService;
use App\Services\DashboardStatsService;

class ProcessProductImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 0;
    public $tries = 1;

    private $filePath;
    private $regionId;
    private $fileName;
    private $historyId;
    private $measurementSystem;

    public function __construct(
        string $filePath,
        int $regionId,
        string $fileName,
        int $historyId,
        string $measurementSystem = 'kg_cm'
    ) {
        $this->filePath = $filePath;
        $this->regionId = $regionId;
        $this->fileName = $fileName;
        $this->historyId = $historyId;
        $this->measurementSystem = $measurementSystem;
    }

    public function handle(
        FileHandlerService $fileHandler,
        CsvParserService $csvParser,
        ProductProcessorService $productProcessor,
        ImportHistoryService $historyService,
        ProductFlatSyncService $flatSyncService,
        DashboardStatsService $dashboardStatsService // Add this
    ) {
        set_time_limit(0);

        $historyService->markInProgress($this->historyId);

        Log::info('🔄 CSV import job started', [
            'history_id' => $this->historyId,
            'file' => $this->fileName,
            'region_id' => $this->regionId
        ]);

        $fullPath = $fileHandler->getFullPath($this->filePath);

        if (!$fileHandler->exists($this->filePath)) {
            Log::error('❌ Import file not found: ' . $fullPath);
            $historyService->markFailed($this->historyId, 'File not found: ' . $fullPath);
            $historyService->sendAllNotifications($this->historyId, false, []);
            return;
        }

        try {
            $stats = [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [],
                'synced_products' => []
            ];

            // Preload attributes and language
            $attributes = Attribute::all()->keyBy('code');
            $defaultLanguage = Language::where('is_default', true)->firstOrFail();
            $languageId = $defaultLanguage->id;

            // Set processor context
            $productProcessor->setContext($this->regionId, $this->measurementSystem);

            // Count total rows for progress tracking
            $totalRows = $csvParser->countRows($fullPath);
            Log::info("📈 File has {$totalRows} rows to process", ['history_id' => $this->historyId]);

            // Track seen SKUs to prevent duplicates
            $seenSkus = [];

            // Process file in chunks
            $csvParser->readInChunks($fullPath, function ($chunk, $headers, $rowNumber) use (&$stats, &$seenSkus, $productProcessor, $attributes, $languageId, $totalRows) {
                // Filter out duplicates and empty SKUs
                $validChunk = [];
                foreach ($chunk as $item) {
                    $sku = trim($item['data']['sku'] ?? '');

                    if (empty($sku)) {
                        $stats['skipped']++;
                        continue;
                    }

                    if (isset($seenSkus[$sku])) {
                        $stats['skipped']++;
                        $stats['errors'][] = "Duplicate SKU in file: {$sku} (row {$item['row_number']})";
                        continue;
                    }

                    $seenSkus[$sku] = true;
                    $item['sku'] = $sku;
                    $validChunk[] = $item;
                }

                // Process valid chunk
                if (!empty($validChunk)) {
                    $productProcessor->processChunk($validChunk, $attributes, $languageId, $stats);
                }

                // Progress logging
                if ($rowNumber % 500 === 0) {
                    $progress = round(($rowNumber / $totalRows) * 100, 2);
                    Log::info("📦 Processing progress: {$progress}% ({$rowNumber}/{$totalRows})", [
                        'history_id' => $this->historyId,
                        'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                        'stats' => [
                            'created' => $stats['created'],
                            'updated' => $stats['updated'],
                            'skipped' => $stats['skipped']
                        ]
                    ]);
                }

                // Memory management
                if ($rowNumber % 1000 === 0) {
                    gc_collect_cycles();
                }
            }, 50);

            // Sync to product_flat table
            $this->syncToProductFlat($stats['synced_products'], $flatSyncService);

            // Clean up file
            $fileHandler->deleteFile($this->filePath);

            // Finalize import
            // $this->finalizeImport($historyService, $stats);
            $this->finalizeImport($historyService, $stats, $dashboardStatsService);

        } catch (\Exception $e) {
            $this->handleImportError($fileHandler, $historyService, $e, $stats);
        }
    }

    /**
     * Sync products to product_flat table
     */
    private function syncToProductFlat(array $productIds, ProductFlatSyncService $flatSyncService): void
    {
        if (empty($productIds)) {
            Log::info('⚠️ No products to sync to product_flat', ['history_id' => $this->historyId]);
            return;
        }

        $uniqueProductIds = array_unique($productIds);
        $totalProducts = count($uniqueProductIds);

        Log::info('🔄 Starting product_flat sync', [
            'history_id' => $this->historyId,
            'total_products' => $totalProducts,
            'region_id' => $this->regionId
        ]);

        $syncedCount = 0;

        foreach (array_chunk($uniqueProductIds, 50) as $batch) {
            foreach ($batch as $productId) {
                try {
                    $flatSyncService->syncProductRegion($productId, $this->regionId);
                    $syncedCount++;

                    if ($syncedCount % 100 === 0) {
                        $progress = round(($syncedCount / $totalProducts) * 100, 2);
                        Log::info("📊 Flat sync progress: {$progress}% ({$syncedCount}/{$totalProducts})");
                    }

                } catch (\Exception $e) {
                    Log::error('❌ Failed to sync product to product_flat', [
                        'product_id' => $productId,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            gc_collect_cycles();
        }

        Log::info('✅ Product_flat sync completed', [
            'history_id' => $this->historyId,
            'synced' => $syncedCount
        ]);
    }

    /**
     * Finalize import and update history
     */
    private function finalizeImport(
        ImportHistoryService $historyService,
        array $stats,
        DashboardStatsService $dashboardStatsService // Add parameter
    ): void {
        $errors = $stats['errors'] ?? [];
        $successStats = [
            'created' => $stats['created'],
            'updated' => $stats['updated'],
            'skipped' => $stats['skipped'],
            'synced_to_flat' => count($stats['synced_products'] ?? [])
        ];

        $success = empty($errors);
        $historyService->markCompleted($this->historyId, $successStats, $errors);

        Log::info($success ? '✅ Import completed successfully' : '⚠️ Import completed with errors', [
            'history_id' => $this->historyId,
            'stats' => $successStats
        ]);

        $historyService->sendAllNotifications($this->historyId, $success, $successStats, array_slice($errors, 0, 10));

        // Recompile dashboard stats only on full success
        if ($success) {
            try {
                $result = $dashboardStatsService->compileAll();

                if ($result['success']) {
                    Log::info('📊 Dashboard statistics recompiled successfully', [
                        'history_id' => $this->historyId,
                        'compiled_regions' => $result['compiled'],
                        'duration_seconds' => $result['duration']
                    ]);
                } else {
                    Log::warning('⚠️ Dashboard stats compilation failed after import', [
                        'history_id' => $this->historyId,
                        'error' => $result['error'] ?? 'Unknown'
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('💥 Failed to recompile dashboard stats after import', [
                    'history_id' => $this->historyId,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Handle import errors
     */
    private function handleImportError(
        FileHandlerService $fileHandler,
        ImportHistoryService $historyService,
        \Exception $e,
        array $stats
    ): void {
        $fileHandler->deleteFile($this->filePath);

        $shortError = substr($e->getMessage(), 0, 200);
        $allErrors = array_merge($stats['errors'] ?? [], [$shortError]);

        $historyService->markFailed($this->historyId, $shortError);

        Log::error('💥 Import job failed', [
            'history_id' => $this->historyId,
            'error' => $shortError,
            'file' => $this->fileName
        ]);

        $historyService->sendAllNotifications($this->historyId, false, $stats, array_slice($allErrors, 0, 10));
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception)
    {
        $historyService = app(ImportHistoryService::class);
        $historyService->markFailed($this->historyId, $exception->getMessage());

        Log::error('💥 Import job failed completely', [
            'history_id' => $this->historyId,
            'error' => $exception->getMessage()
        ]);

        $fileHandler = app(FileHandlerService::class);
        $fileHandler->deleteFile($this->filePath);
    }
}
