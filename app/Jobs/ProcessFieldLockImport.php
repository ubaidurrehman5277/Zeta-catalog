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
use App\Services\Import\LockProcessorService;
use App\Services\Import\ImportHistoryService;

class ProcessFieldLockImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 1;

    private $filePath;
    private $regionId;
    private $action;
    private $userId;
    private $historyId;
    private $options;

    public function __construct(
        string $filePath,
        int $regionId,
        string $action,
        int $userId,
        int $historyId,
        array $options = []
    ) {
        $this->filePath = $filePath;
        $this->regionId = $regionId;
        $this->action = $action;
        $this->userId = $userId;
        $this->historyId = $historyId;
        $this->options = $options;
    }

    public function handle(
        FileHandlerService $fileHandler,
        CsvParserService $csvParser,
        LockProcessorService $lockProcessor,
        ImportHistoryService $historyService
    ) {
        set_time_limit(0);

        $historyService->markInProgress($this->historyId);

        Log::info('🔒 Field lock import job started', [
            'history_id' => $this->historyId,
            'region_id' => $this->regionId,
            'action' => $this->action
        ]);

        $fullPath = $fileHandler->getFullPath($this->filePath);

        if (!$fileHandler->exists($this->filePath)) {
            Log::error('❌ Import file not found: ' . $fullPath);
            $historyService->markFailed($this->historyId, 'File not found: ' . $fullPath);
            return;
        }

        try {
            $stats = [
                'processed' => 0,
                'skipped' => 0,
                'errors' => []
            ];

            // Set processor context
            $lockProcessor->setContext($this->regionId, $this->action, $this->userId, $this->options);

            // Count total rows
            $totalRows = $csvParser->countRows($fullPath);
            Log::info("📈 File has {$totalRows} rows to process", ['history_id' => $this->historyId]);

            $seenCombos = [];

            // Process file in chunks
            $csvParser->readInChunks($fullPath, function($chunk, $headers, $rowNumber) use (
                &$stats,
                &$seenCombos,
                $lockProcessor,
                $totalRows
            ) {
                // Prepare chunk data
                $processedChunk = [];
                foreach ($chunk as $item) {
                    $sku = trim($item['data']['sku'] ?? '');
                    $attributeCode = trim($item['data']['attribute_code'] ?? '');
                    $isLocked = (int)($item['data']['is_locked'] ?? 0);

                    if (empty($sku) || empty($attributeCode)) {
                        $stats['skipped']++;
                        continue;
                    }

                    // Skip duplicate SKU+attribute combinations
                    $combo = $sku . '|' . $attributeCode;
                    if (isset($seenCombos[$combo])) {
                        $stats['skipped']++;
                        $stats['errors'][] = "Duplicate SKU+Attribute: {$sku} / {$attributeCode} (row {$item['row_number']})";
                        continue;
                    }

                    $seenCombos[$combo] = true;

                    $processedChunk[] = [
                        'sku' => $sku,
                        'attribute_code' => $attributeCode,
                        'is_locked' => $isLocked
                    ];
                }

                // Process chunk
                if (!empty($processedChunk)) {
                    $lockProcessor->processFieldLockChunk($processedChunk, $stats);
                }

                // Progress logging
                if ($rowNumber % 100 === 0) {
                    $progress = round(($rowNumber / $totalRows) * 100, 2);
                    Log::info("📦 Field lock progress: {$progress}% ({$rowNumber}/{$totalRows})", [
                        'history_id' => $this->historyId,
                        'stats' => [
                            'processed' => $stats['processed'],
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
     * Finalize import
     */
    private function finalizeImport(ImportHistoryService $historyService, array $stats): void
    {
        $errors = $stats['errors'] ?? [];
        $successStats = [
            'processed' => $stats['processed'],
            'skipped' => $stats['skipped'],
        ];

        $success = empty($errors);
        $historyService->markCompleted($this->historyId, $successStats, $errors);

        Log::info($success ? '✅ Field lock import completed' : '⚠️ Field lock import completed with errors', [
            'history_id' => $this->historyId,
            'stats' => $successStats
        ]);
    }

    /**
     * Handle errors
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

        Log::error('💥 Field lock import failed', [
            'history_id' => $this->historyId,
            'error' => $shortError
        ]);
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception)
    {
        $historyService = app(ImportHistoryService::class);
        $historyService->markFailed($this->historyId, $exception->getMessage());

        Log::error('💥 Field lock import job failed completely', [
            'history_id' => $this->historyId,
            'error' => $exception->getMessage()
        ]);

        $fileHandler = app(FileHandlerService::class);
        $fileHandler->deleteFile($this->filePath);
    }
}
