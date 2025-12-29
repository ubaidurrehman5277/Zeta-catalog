<?php

namespace App\Services\Import;

use App\Models\ImportHistory;
use App\Models\Region;
use App\Jobs\ProcessProductImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates the entire import process
 * Coordinates file handling, validation, and job dispatching
 */
class ImportOrchestratorService
{
    protected $fileHandler;
    protected $csvParser;
    protected $historyService;

    public function __construct(
        FileHandlerService $fileHandler,
        CsvParserService $csvParser,
        ImportHistoryService $historyService
    ) {
        $this->fileHandler = $fileHandler;
        $this->csvParser = $csvParser;
        $this->historyService = $historyService;
    }

    /**
     * Handle CSV file upload and queue import
     */
    public function importFromUpload(UploadedFile $file, int $regionId, int $userId): array
    {
        // Validate encoding
        $tempPath = $file->getRealPath();
        if (!$this->fileHandler->validateEncoding($tempPath)) {
            throw new \Exception('File must be UTF-8 encoded. Please save your file as UTF-8 and try again.');
        }

        // Get region and measurement system
        $region = Region::findOrFail($regionId);
        $measurementSystem = $region->measurement_system;

        // Store file
        $fileInfo = $this->fileHandler->storeUploadedFile($file, $userId);

        // Validate CSV structure
        $fullPath = $this->fileHandler->getFullPath($fileInfo['path']);
        $headers = $this->csvParser->getHeaders($fullPath);
        $this->csvParser->validateHeaders($headers);

        // Create import history
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => $regionId,
            'filename' => $fileInfo['filename'],
            'status' => 0, // Pending
        ]);

        // Archive file
        $archivedPath = $this->fileHandler->archiveFile($fileInfo['path'], $history->id);
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch job
        ProcessProductImport::dispatch(
            $fileInfo['path'],
            $regionId,
            $fileInfo['filename'],
            $history->id,
            $measurementSystem
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'Import has been queued and will process in the background.'
        ];
    }

    /**
     * Handle FTP import
     */
    public function importFromFtp(array $ftpConfig, int $regionId, int $userId, string $remotePath): array
    {
        // Get region and measurement system
        $region = Region::findOrFail($regionId);
        $measurementSystem = $region->measurement_system;

        // Download file from FTP
        $fileInfo = $this->fileHandler->downloadFromFtp($ftpConfig, $remotePath);

        // Validate encoding
        $fullPath = $this->fileHandler->getFullPath($fileInfo['path']);
        if (!$this->fileHandler->validateEncoding($fullPath)) {
            $this->fileHandler->deleteFile($fileInfo['path']);
            throw new \Exception('Downloaded file is not UTF-8 encoded.');
        }

        // Validate CSV structure
        $headers = $this->csvParser->getHeaders($fullPath);
        $this->csvParser->validateHeaders($headers);

        // Create import history
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => $regionId,
            'filename' => $fileInfo['filename'],
            'status' => 0, // Pending
        ]);

        // Archive file
        $archivedPath = $this->fileHandler->archiveFile($fileInfo['path'], $history->id);
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch job
        ProcessProductImport::dispatch(
            $fileInfo['path'],
            $regionId,
            $fileInfo['filename'],
            $history->id,
            $measurementSystem
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'FTP import has been queued and will process in the background.'
        ];
    }

    /**
     * Handle scheduled/cron import
     */
    public function importFromSchedule(array $ftpConfig, int $regionId, string $remotePath): array
    {
        return $this->importFromFtp($ftpConfig, $regionId, 1, $remotePath); // System user ID = 1
    }

    /**
     * Handle Price/Stock FTP import using specific file path
     */
    public function importPriceStockFromFtp(array $ftpConfig, int $priceStockRegionId, int $userId, string $remotePath): array
    {
        // Download file from FTP
        $fileInfo = $this->fileHandler->downloadFromFtp($ftpConfig, $remotePath);

        // Validate encoding
        $fullPath = $this->fileHandler->getFullPath($fileInfo['path']);
        if (!$this->fileHandler->validateEncoding($fullPath)) {
            $this->fileHandler->deleteFile($fileInfo['path']);
            throw new \Exception('Downloaded file is not UTF-8 encoded.');
        }

        // Create import history with price_stock_region_id
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => null,
            'price_stock_region_id' => $priceStockRegionId, // ← IMPORTANT
            'filename' => $fileInfo['filename'],
            'status' => 0,
        ]);

        // Archive file
        $archivedPath = $this->fileHandler->archiveFile($fileInfo['path'], $history->id);
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch dedicated price/stock job
        \App\Jobs\ProcessPriceStockImport::dispatch(
            $fileInfo['path'],
            $fileInfo['filename'],
            $history->id,
            $priceStockRegionId
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'Price & Stock FTP import has been queued.'
        ];
    }
}
