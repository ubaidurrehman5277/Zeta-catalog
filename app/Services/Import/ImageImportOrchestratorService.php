<?php

namespace App\Services\Import;

use App\Jobs\ProcessImageImport;
use App\Jobs\ProcessFtpImageImport;
use App\Models\Region;
use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates image import from all sources (upload, FTP, cron)
 */
class ImageImportOrchestratorService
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
     * Handle CSV file upload for images
     */
    public function importFromUpload(UploadedFile $file, int $regionId, int $userId): array
    {
        // Validate encoding
        $tempPath = $file->getRealPath();
        if (!$this->fileHandler->validateEncoding($tempPath)) {
            throw new \Exception('File must be UTF-8 encoded. Please save your file as UTF-8 and try again.');
        }

        // Store file
        $fileInfo = $this->fileHandler->storeUploadedFile($file, $userId, 'imports/images');

        // Validate CSV structure
        $fullPath = $this->fileHandler->getFullPath($fileInfo['path']);
        $headers = $this->csvParser->getHeaders($fullPath);
        $this->csvParser->validateHeaders($headers, ['sku', 'image_url']);

        // Create import history
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => $regionId,
            'filename' => $fileInfo['filename'],
            'type' => 'image_csv',
            'status' => 0, // Pending
        ]);

        // Archive file
        $archivedPath = $this->fileHandler->archiveFile($fileInfo['path'], $history->id);
        $history->update(['archived_path' => $archivedPath]);

        // Dispatch job
        ProcessImageImport::dispatch(
            $fileInfo['path'],
            $regionId,
            $fileInfo['filename'],
            $history->id
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'Image import has been queued and will process in the background.'
        ];
    }

    /**
     * Handle FTP image import
     */
    public function importFromFtp(array $ftpConfig, int $regionId, int $userId, string $remotePath = '/images'): array
    {
        // Validate FTP config
        if (empty($ftpConfig['host']) || empty($ftpConfig['username']) || empty($ftpConfig['password'])) {
            throw new \Exception('Incomplete FTP configuration');
        }

        // Create import history
        $history = $this->historyService->createHistory([
            'user_id' => $userId,
            'region_id' => $regionId,
            'filename' => 'ftp_images_' . time() . '.log',
            'type' => 'image_ftp',
            'status' => 0, // Pending
        ]);

        // Dispatch FTP job
        ProcessFtpImageImport::dispatch(
            $ftpConfig,
            $regionId,
            $history->id,
            $remotePath
        )->delay(now()->addSeconds(5));

        return [
            'history_id' => $history->id,
            'message' => 'FTP image import has been queued and will process in the background.'
        ];
    }

    /**
     * Handle scheduled/cron image import
     */
    public function importFromSchedule(array $ftpConfig, int $regionId, string $remotePath = '/images'): array
    {
        return $this->importFromFtp($ftpConfig, $regionId, 1, $remotePath); // System user ID = 1
    }

    /**
     * Import from store FTP
     */
    public function importFromStore(int $storeId, int $userId): array
    {
        $store = Store::with('region')->findOrFail($storeId);

        if (empty($store->ftp_host) || empty($store->ftp_username) || empty($store->ftp_password)) {
            throw new \Exception("Store {$store->name} does not have complete FTP configuration.");
        }

        $ftpConfig = [
            'host' => $store->ftp_host,
            'port' => $store->ftp_port ?? 21,
            'username' => $store->ftp_username,
            'password' => $store->ftp_password,
        ];

        $remotePath = $store->ftp_image_path ?? '/images';

        return $this->importFromFtp($ftpConfig, $store->region_id, $userId, $remotePath);
    }
}
