<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Services\Import\FileHandlerService;
use App\Services\Import\ImageProcessorService;
use App\Services\Import\ImportHistoryService;

class ProcessFtpImageImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 1;

    private $ftpConfig;
    private $regionId;
    private $historyId;
    private $remotePath;

    public function __construct(
        array $ftpConfig,
        int $regionId,
        int $historyId,
        string $remotePath = '/images'
    ) {
        $this->ftpConfig = $ftpConfig;
        $this->regionId = $regionId;
        $this->historyId = $historyId;
        $this->remotePath = $remotePath;
    }

    public function handle(
        FileHandlerService $fileHandler,
        ImageProcessorService $imageProcessor,
        ImportHistoryService $historyService
    ) {
        set_time_limit(0);

        $historyService->markInProgress($this->historyId);

        Log::info('🖼️ FTP image import job started', [
            'history_id' => $this->historyId,
            'region_id' => $this->regionId,
            'ftp_host' => $this->ftpConfig['host']
        ]);

        try {
            $stats = [
                'updated' => 0,
                'skipped' => 0,
                'images_processed' => 0,
                'errors' => []
            ];

            // Set processor context
            $imageProcessor->setContext($this->regionId);

            // Connect to FTP
            $connection = $this->connectToFtp();

            try {
                // List all image files from FTP
                $files = $this->listFtpImages($connection);

                if (empty($files)) {
                    throw new \Exception('No image files found on FTP server');
                }

                Log::info("📂 Found {$files['total']} image files on FTP", [
                    'history_id' => $this->historyId
                ]);

                // Download and process in chunks
                $chunkSize = 50;
                $chunks = array_chunk($files['images'], $chunkSize);
                $processedCount = 0;

                foreach ($chunks as $chunk) {
                    $downloadedFiles = [];

                    // Download chunk files
                    foreach ($chunk as $file) {
                        try {
                            $localPath = $this->downloadFtpFile($connection, $file);
                            $downloadedFiles[] = [
                                'basename' => basename($file),
                                'local_path' => $localPath,
                                'remote_path' => $file
                            ];
                        } catch (\Exception $e) {
                            $stats['errors'][] = "Failed to download {$file}: " . $e->getMessage();
                        }
                    }

                    // Process downloaded files
                    if (!empty($downloadedFiles)) {
                        $imageProcessor->processFromFtp($downloadedFiles, $stats);
                    }

                    // Clean up temp files
                    foreach ($downloadedFiles as $file) {
                        Storage::disk('local')->delete($file['local_path']);
                    }

                    $processedCount += count($chunk);

                    // Progress logging
                    $progress = round(($processedCount / $files['total']) * 100, 2);
                    Log::info("📦 FTP processing progress: {$progress}% ({$processedCount}/{$files['total']})", [
                        'history_id' => $this->historyId,
                        'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB'
                    ]);

                    gc_collect_cycles();
                }

            } finally {
                ftp_close($connection);
            }

            // Clean up temp directory
            Storage::disk('local')->deleteDirectory('temp/ftp_images');

            // Finalize import
            $this->finalizeImport($historyService, $stats);

        } catch (\Exception $e) {
            $this->handleImportError($historyService, $e, $stats);
        }
    }

    /**
     * Connect to FTP server
     */
    private function connectToFtp()
    {
        $connection = ftp_connect($this->ftpConfig['host'], $this->ftpConfig['port'] ?? 21);

        if (!$connection) {
            throw new \Exception("Failed to connect to FTP server: {$this->ftpConfig['host']}");
        }

        if (!ftp_login($connection, $this->ftpConfig['username'], $this->ftpConfig['password'])) {
            ftp_close($connection);
            throw new \Exception("FTP login failed for user: {$this->ftpConfig['username']}");
        }

        ftp_pasv($connection, true);

        return $connection;
    }

    /**
     * List all image files from FTP directory
     */
    private function listFtpImages($connection): array
    {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $allFiles = $this->ftpListRecursive($connection, $this->remotePath);

        $imageFiles = array_filter($allFiles, function($file) use ($allowedExtensions) {
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            return in_array($extension, $allowedExtensions);
        });

        return [
            'images' => array_values($imageFiles),
            'total' => count($imageFiles)
        ];
    }

    /**
     * Recursively list FTP directory
     */
    private function ftpListRecursive($connection, string $directory): array
    {
        $files = [];
        $list = ftp_nlist($connection, $directory);

        if ($list === false) {
            return $files;
        }

        foreach ($list as $item) {
            // Skip . and ..
            if (basename($item) === '.' || basename($item) === '..') {
                continue;
            }

            // Check if it's a directory
            $size = ftp_size($connection, $item);
            if ($size === -1) {
                // It's a directory, recurse
                $files = array_merge($files, $this->ftpListRecursive($connection, $item));
            } else {
                // It's a file
                $files[] = $item;
            }
        }

        return $files;
    }

    /**
     * Download single file from FTP
     */
    private function downloadFtpFile($connection, string $remotePath): string
    {
        $timestamp = time();
        $fileName = basename($remotePath);
        $localPath = "temp/ftp_images/{$timestamp}_{$fileName}";
        $fullLocalPath = Storage::disk('local')->path($localPath);

        // Create directory if not exists
        $directory = dirname($fullLocalPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        if (!ftp_get($connection, $fullLocalPath, $remotePath, FTP_BINARY)) {
            throw new \Exception("Failed to download: {$remotePath}");
        }

        return $localPath;
    }

    /**
     * Finalize import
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

        Log::info($success ? '✅ FTP image import completed' : '⚠️ FTP image import completed with errors', [
            'history_id' => $this->historyId,
            'stats' => $successStats
        ]);

        $historyService->sendAllNotifications($this->historyId, $success, $successStats, array_slice($errors, 0, 10));
    }

    /**
     * Handle errors
     */
    private function handleImportError(ImportHistoryService $historyService, \Exception $e, array $stats): void
    {
        // Clean up temp files
        Storage::disk('local')->deleteDirectory('temp/ftp_images');

        $shortError = substr($e->getMessage(), 0, 200);
        $allErrors = array_merge($stats['errors'] ?? [], [$shortError]);

        $historyService->markFailed($this->historyId, $shortError);

        Log::error('💥 FTP image import failed', [
            'history_id' => $this->historyId,
            'error' => $shortError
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

        Log::error('💥 FTP image import job failed completely', [
            'history_id' => $this->historyId,
            'error' => $exception->getMessage()
        ]);

        // Clean up
        Storage::disk('local')->deleteDirectory('temp/ftp_images');
    }
}
