<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Services\Import\FileHandlerService;
use App\Services\Import\CsvParserService;
use App\Services\Import\ImageProcessorService;
use App\Services\Import\ImportHistoryService;

class ProcessImageImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 1;

    private $filePath;
    private $regionId;
    private $fileName;
    private $historyId;

    public function __construct(
        string $filePath,
        int $regionId,
        string $fileName,
        int $historyId
    ) {
        $this->filePath = $filePath;
        $this->regionId = $regionId;
        $this->fileName = $fileName;
        $this->historyId = $historyId;
    }

    public function handle(
        FileHandlerService $fileHandler,
        CsvParserService $csvParser,
        ImageProcessorService $imageProcessor,
        ImportHistoryService $historyService
    ) {
        set_time_limit(0);

        $historyService->markInProgress($this->historyId);

        Log::info('🖼️ Image CSV import job started', [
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
                'updated' => 0,
                'skipped' => 0,
                'images_processed' => 0,
                'errors' => []
            ];

            // Set processor context
            $imageProcessor->setContext($this->regionId);

            // Count total rows
            $totalRows = $csvParser->countRows($fullPath);
            Log::info("📈 File has {$totalRows} rows to process", ['history_id' => $this->historyId]);

            $seenSkus = [];

            // Process file in chunks
            $csvParser->readInChunks($fullPath, function($chunk, $headers, $rowNumber) use (
                &$stats,
                &$seenSkus,
                $imageProcessor,
                $totalRows
            ) {
                // Prepare chunk data
                $processedChunk = [];
                foreach ($chunk as $item) {
                    $sku = trim($item['data']['sku'] ?? '');
                    $imageUrlString = trim($item['data']['image_url'] ?? '');

                    if (empty($sku) || empty($imageUrlString)) {
                        $stats['skipped']++;
                        continue;
                    }

                    // Skip duplicate SKUs
                    if (isset($seenSkus[$sku])) {
                        $stats['skipped']++;
                        $stats['errors'][] = "Duplicate SKU in file: {$sku} (row {$item['row_number']})";
                        continue;
                    }

                    $seenSkus[$sku] = true;

                    // Parse image URLs
                    $imageUrls = $imageProcessor->parseImageUrls($imageUrlString);

                    if (empty($imageUrls)) {
                        $stats['skipped']++;
                        continue;
                    }

                    $processedChunk[] = [
                        'sku' => $sku,
                        'image_urls' => $imageUrls
                    ];
                }

                // Process chunk
                if (!empty($processedChunk)) {
                    $imageProcessor->processFromCsv($processedChunk, $stats);
                }

                // Progress logging
                if ($rowNumber % 100 === 0) {
                    $progress = round(($rowNumber / $totalRows) * 100, 2);
                    Log::info("📦 Image processing progress: {$progress}% ({$rowNumber}/{$totalRows})", [
                        'history_id' => $this->historyId,
                        'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                        'stats' => [
                            'updated' => $stats['updated'],
                            'images_processed' => $stats['images_processed'],
                            'skipped' => $stats['skipped']
                        ]
                    ]);
                }

                // Memory cleanup
                if ($rowNumber % 500 === 0) {
                    gc_collect_cycles();
                }
            }, 50);

            // Clean up file
            $fileHandler->deleteFile($this->filePath);

            // Finalize import
            $this->finalizeImport($historyService, $stats);

        } catch (\Exception $e) {
            $this->handleImportError($fileHandler, $historyService, $e, $stats);
        }
    }

    /**
     * Finalize import and update history
     */
    private function finalizeImport(ImportHistoryService $historyService, array $stats): void
    {
        $errors = $stats['errors'] ?? [];
        $successStats = [
            'updated' => $stats['updated'],
            'skipped' => $stats['skipped'],
            'images_processed' => $stats['images_processed']
        ];

        $success = empty($errors);
        $historyService->markCompleted($this->historyId, $successStats, $errors);

        Log::info($success ? '✅ Image import completed successfully' : '⚠️ Image import completed with errors', [
            'history_id' => $this->historyId,
            'stats' => $successStats
        ]);

        $historyService->sendAllNotifications($this->historyId, $success, $successStats, array_slice($errors, 0, 10));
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

        Log::error('💥 Image import job failed', [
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

        Log::error('💥 Image import job failed completely', [
            'history_id' => $this->historyId,
            'error' => $exception->getMessage()
        ]);

        $fileHandler = app(FileHandlerService::class);
        $fileHandler->deleteFile($this->filePath);
    }
}
