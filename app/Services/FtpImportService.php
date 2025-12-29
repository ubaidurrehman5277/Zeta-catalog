<?php

namespace App\Services;

use App\Models\FeedRegion;
use App\Jobs\ImportFtpPriceStockJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FtpImportService
{
    /**
     * Download and import file from FTP for a specific feed region
     */
    public function importFromFeedRegion($feedRegionId, $vendorName, $remoteFilePath)
    {
        $feedRegion = FeedRegion::findOrFail($feedRegionId);

        try {
            // Download file from FTP
            $localFilePath = $this->downloadFromFtp($feedRegion, $remoteFilePath);

            if (!$localFilePath) {
                throw new \Exception("Failed to download file from FTP");
            }

            // Dispatch job to process the file
            ImportFtpPriceStockJob::dispatch($feedRegionId, $vendorName, $localFilePath);

            Log::info("FTP import dispatched for Feed Region: {$feedRegion->name}, Vendor: {$vendorName}");

            return true;
        } catch (\Exception $e) {
            Log::error("FTP import error for Feed Region {$feedRegion->name}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Download file from FTP server
     */
    private function downloadFromFtp(FeedRegion $feedRegion, $remoteFilePath)
    {
        $localFileName = 'ftp_imports/' . $feedRegion->id . '_' . time() . '_' . basename($remoteFilePath);
        $localFilePath = storage_path('app/' . $localFileName);

        // Ensure directory exists
        $directory = dirname($localFilePath);
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            if ($feedRegion->protocol === 'ftp') {
                return $this->downloadViaFtp($feedRegion, $remoteFilePath, $localFilePath);
            } elseif ($feedRegion->protocol === 'sftp') {
                return $this->downloadViaSftp($feedRegion, $remoteFilePath, $localFilePath);
            } else {
                throw new \Exception("Unsupported protocol: {$feedRegion->protocol}");
            }
        } catch (\Exception $e) {
            Log::error("FTP download failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Download via FTP
     */
    private function downloadViaFtp(FeedRegion $feedRegion, $remoteFilePath, $localFilePath)
    {
        $ftpConn = ftp_connect($feedRegion->host, $feedRegion->port ?? 21);

        if (!$ftpConn) {
            throw new \Exception("Could not connect to FTP server");
        }

        $login = ftp_login($ftpConn, $feedRegion->username, $feedRegion->password);

        if (!$login) {
            ftp_close($ftpConn);
            throw new \Exception("FTP login failed");
        }

        // Enable passive mode
        ftp_pasv($ftpConn, true);

        $download = ftp_get($ftpConn, $localFilePath, $remoteFilePath, FTP_BINARY);

        ftp_close($ftpConn);

        if (!$download) {
            throw new \Exception("Failed to download file via FTP");
        }

        return $localFilePath;
    }

    /**
     * Download via SFTP (requires phpseclib)
     */
    private function downloadViaSftp(FeedRegion $feedRegion, $remoteFilePath, $localFilePath)
    {
        // Check if phpseclib is installed
        if (!class_exists('\phpseclib3\Net\SFTP')) {
            throw new \Exception("phpseclib3 is required for SFTP. Install via: composer require phpseclib/phpseclib");
        }

        $sftp = new \phpseclib3\Net\SFTP($feedRegion->host, $feedRegion->port ?? 22);

        if (!$sftp->login($feedRegion->username, $feedRegion->password)) {
            throw new \Exception("SFTP login failed");
        }

        $contents = $sftp->get($remoteFilePath);

        if ($contents === false) {
            throw new \Exception("Failed to download file via SFTP");
        }

        file_put_contents($localFilePath, $contents);

        return $localFilePath;
    }

    /**
     * Import all feed regions
     */
    public function importAllFeedRegions($vendorName, $remoteFilePath)
    {
        $feedRegions = FeedRegion::all();

        foreach ($feedRegions as $feedRegion) {
            try {
                $this->importFromFeedRegion($feedRegion->id, $vendorName, $remoteFilePath);
            } catch (\Exception $e) {
                Log::error("Failed to import from feed region {$feedRegion->name}: " . $e->getMessage());
            }
        }
    }
}
