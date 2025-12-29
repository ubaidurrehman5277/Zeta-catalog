<?php

namespace App\Services\Import;

use App\Jobs\ProcessFullLockImport;
use App\Jobs\ProcessFieldLockImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates lock import from all sources (upload, FTP, cron)
 */
class LockImportOrchestratorService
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
     * Handle full lock CSV upload
     */
    public function fullLockFromUpload(UploadedFile $file, int $regionId, string $action, int $userId, array $options = []): array
    {
        // Validate encoding
        $tempPath = $file->getRealPath();
        if (!$this->fileHandler->validateEncoding($tempPath)) {
            throw new \Exception('File must be UTF-8 encoded. Please save your file as UTF-8 and try again.');
        }

        // Store file
        $fileInfo = $this->fileHandler->storeUploadedFile($file, $userId, 'imports/locks/full');

        // Validate CSV structure
        $fullPath = $this->fileHandler->getFullPath($fileInfo['path']);
        $headers = $this->csvParser->getHeaders($fullPath);
        $this->csvParser->validateHeaders($headers, ['sku', 'is_locked']);

        // Create import history
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => $regionId,
            'filename' => $fileInfo['filename'],
            'type' => 'full_lock',
            'status' => 0, // Pending
        ]);

        // Archive file
        $archivedPath = $this->fileHandler->archiveFile($fileInfo['path'], $history->id);
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch job
        ProcessFullLockImport::dispatch(
            $fileInfo['path'],
            $regionId,
            $action,
            $userId,
            $history->id,
            $options
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'Full lock import has been queued and will process in the background.'
        ];
    }

    /**
     * Handle field lock CSV upload
     */
    public function fieldLockFromUpload(UploadedFile $file, int $regionId, string $action, int $userId, array $options = []): array
    {
        // Validate encoding
        $tempPath = $file->getRealPath();
        if (!$this->fileHandler->validateEncoding($tempPath)) {
            throw new \Exception('File must be UTF-8 encoded. Please save your file as UTF-8 and try again.');
        }

        // Store file
        $fileInfo = $this->fileHandler->storeUploadedFile($file, $userId, 'imports/locks/field');

        // Validate CSV structure
        $fullPath = $this->fileHandler->getFullPath($fileInfo['path']);
        $headers = $this->csvParser->getHeaders($fullPath);
        $this->csvParser->validateHeaders($headers, ['sku', 'attribute_code', 'is_locked']);

        // Create import history
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => $regionId,
            'filename' => $fileInfo['filename'],
            'type' => 'field_lock',
            'status' => 0, // Pending
        ]);

        // Archive file
        $archivedPath = $this->fileHandler->archiveFile($fileInfo['path'], $history->id);
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch job
        ProcessFieldLockImport::dispatch(
            $fileInfo['path'],
            $regionId,
            $action,
            $userId,
            $history->id,
            $options
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'Field lock import has been queued and will process in the background.'
        ];
    }
}
