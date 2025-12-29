<?php

namespace App\Jobs;

use App\Models\ImportHistory;
use App\Services\Import\FileHandlerService;
use App\Services\Import\ImportHistoryService;
use App\Services\Import\PriceStockProcessorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPriceStockImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 7200;
    public $tries = 1;

    private $filePath;
    private $filename;
    private $historyId;
    private $priceStockRegionId;

    public function __construct(string $filePath, string $filename, int $historyId, int $priceStockRegionId)
    {
        $this->filePath = $filePath;
        $this->filename = $filename;
        $this->historyId = $historyId;
        $this->priceStockRegionId = $priceStockRegionId;
    }

    public function handle(
        FileHandlerService $fileHandler,
        ImportHistoryService $historyService,
        PriceStockProcessorService $processor
    ) {
        set_time_limit(0);

        $historyService->markInProgress($this->historyId);

        Log::info('Price/Stock import job started', [
            'history_id' => $this->historyId,
            'file' => $this->filename,
            'price_stock_region_id' => $this->priceStockRegionId
        ]);

        $fullPath = $fileHandler->getFullPath($this->filePath);

        if (!$fileHandler->exists($this->filePath)) {
            Log::error('Price/Stock import file not found', ['path' => $fullPath]);
            $historyService->markFailed($this->historyId, 'File not found');
            return;
        }

        try {
            $stats = [
                'processed' => 0,
                'errors' => []
            ];

            $processor->setContext($this->priceStockRegionId);
            $data = $processor->parseFile($fullPath);

            if (empty($data)) {
                throw new \Exception('No valid rows found in file');
            }

            $processor->processData($data, $stats);

            $fileHandler->deleteFile($this->filePath);

            $success = empty($stats['errors']);
            $historyService->markCompleted($this->historyId, [
                'processed' => $stats['processed'],
                'errors' => count($stats['errors'])
            ], $stats['errors']);

            Log::info($success ? 'Price/Stock import completed' : 'Price/Stock import completed with errors', [
                'history_id' => $this->historyId,
                'stats' => $stats
            ]);

            $historyService->sendAllNotifications($this->historyId, $success, $stats);

        } catch (\Exception $e) {
            $fileHandler->deleteFile($this->filePath);
            $historyService->markFailed($this->historyId, $e->getMessage());
            Log::error('Price/Stock import failed', [
                'history_id' => $this->historyId,
                'error' => $e->getMessage()
            ]);
        }
    }
}
