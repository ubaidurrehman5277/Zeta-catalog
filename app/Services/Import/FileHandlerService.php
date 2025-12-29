<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Handles file operations: upload, download, validation, archiving
 */
class FileHandlerService
{
    /**
     * Validate file encoding (must be UTF-8)
     */
    public function validateEncoding(string $filePath): bool
    {
        $sample = file_get_contents($filePath, false, null, 0, 8192);
        return mb_check_encoding($sample, 'UTF-8');
    }

    /**
     * Store uploaded file and return path
     */
    public function storeUploadedFile(UploadedFile $file, int $userId, string $prefix = 'import'): array
    {
        $username = Str::slug(auth()->user()->name ?? 'system');
        $date = Carbon::now()->format('Y-m-d');
        $folder = "{$prefix}/{$username}/{$date}";

        $timestamp = time();
        $originalName = $file->getClientOriginalName();
        $fileName = $timestamp . '_' . $originalName;

        $filePath = $file->storeAs($folder, $fileName, 'local');

        return [
            'path' => $filePath,
            'filename' => $fileName,
            'original_name' => $originalName
        ];
    }

    /**
     * Archive file for history
     */
    public function archiveFile(string $sourcePath, int $historyId): string
    {
        $archiveFolder = "archives/{$historyId}";
        $fileName = basename($sourcePath);

        $archivedPath = Storage::disk('local')->copy(
            $sourcePath,
            "{$archiveFolder}/{$fileName}"
        );

        return "{$archiveFolder}/{$fileName}";
    }

    /**
     * Download file from FTP
     */
    public function downloadFromFtp(array $ftpConfig, string $remotePath, string $localPrefix = 'ftp_downloads'): array
    {
        $timestamp = time();
        $fileName = $timestamp . '_' . basename($remotePath);
        $localFolder = "{$localPrefix}/" . Carbon::now()->format('Y-m-d');
        $localPath = "{$localFolder}/{$fileName}";

        $connection = $this->connectToFtp($ftpConfig);

        try {
            $tempFile = tmpfile();
            $tempPath = stream_get_meta_data($tempFile)['uri'];

            if (!ftp_get($connection, $tempPath, $remotePath, FTP_BINARY)) {
                throw new \Exception("Failed to download file from FTP: {$remotePath}");
            }

            Storage::disk('local')->put($localPath, file_get_contents($tempPath));
            fclose($tempFile);

            return [
                'path' => $localPath,
                'filename' => $fileName,
                'original_name' => basename($remotePath)
            ];

        } finally {
            ftp_close($connection);
        }
    }

    /**
     * Connect to FTP server
     */
    private function connectToFtp(array $config)
    {
        $connection = ftp_connect($config['host'], $config['port'] ?? 21);

        if (!$connection) {
            throw new \Exception("Failed to connect to FTP server: {$config['host']}");
        }

        if (!ftp_login($connection, $config['username'], $config['password'])) {
            ftp_close($connection);
            throw new \Exception("FTP login failed for user: {$config['username']}");
        }

        ftp_pasv($connection, true);

        return $connection;
    }

    /**
     * Delete file from storage
     */
    public function deleteFile(string $path): bool
    {
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->delete($path);
        }
        return false;
    }

    /**
     * Get full storage path
     */
    public function getFullPath(string $relativePath): string
    {
        return storage_path('app/' . $relativePath);
    }

    /**
     * Check if file exists
     */
    public function exists(string $path): bool
    {
        return Storage::disk('local')->exists($path);
    }
}
