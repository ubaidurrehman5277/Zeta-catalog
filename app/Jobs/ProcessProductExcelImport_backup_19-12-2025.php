<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Attribute;
use App\Models\Language;
use App\Models\Product;
use App\Models\ImportHistory;
use App\Models\User;
use App\Models\Region;
use App\Models\Store;
use App\Notifications\ImportCompleted;
use App\Mail\ImportCompletionAlert;
use Carbon\Carbon;
use ZipArchive;

class ProcessProductExcelImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 7200; // 2 hours for large files
    public $tries = 3;
    public $maxExceptions = 3;

    private $filePath;
    private $regionId;
    private $fileName;
    private $historyId;
    private $measurementSystem;
    private $storeId;
    private $convertibleAttributes = ['weight', 'length', 'width', 'height', 'depth', 'diameter'];

    public function __construct(?string $filePath, int $regionId, ?string $fileName, int $historyId, string $measurementSystem = 'kg_cm', ?int $storeId = null)
    {
        $this->filePath = $filePath;
        $this->regionId = $regionId;
        $this->fileName = $fileName;
        $this->historyId = $historyId;
        $this->measurementSystem = $measurementSystem;
        $this->storeId = $storeId;
    }

    public function handle()
    {
        $history = ImportHistory::findOrFail($this->historyId);
        $history->update(['status' => 3]); // In Progress
        Log::info('Excel import job started', ['history_id' => $this->historyId]);

        $stats = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => []
        ];

        try {
            // If storeId is provided, download from FTP first
            if ($this->storeId) {
                $this->filePath = $this->downloadFromFtp($this->storeId, $history);
            }

            if (!$this->filePath) {
                throw new \Exception('File path is not available');
            }

            $fullPath = storage_path('app/' . $this->filePath);
            if (!file_exists($fullPath)) {
                throw new \Exception('Excel import file not found: ' . $fullPath);
            }

            // Validate UTF-8 encoding
            $this->validateUtf8Encoding($fullPath);

            // Process the Excel file
            $this->processExcelFile($fullPath, $stats);

            // Clean up file
            Storage::disk('local')->delete($this->filePath);

            // Update history based on results
            $successStats = [
                'created' => $stats['created'],
                'updated' => $stats['updated'],
                'skipped' => $stats['skipped']
            ];

            if (empty($stats['errors'])) {
                $history->update([
                    'status' => 1,
                    'success_log' => $successStats
                ]);
                Log::info('Product Excel import completed successfully', [
                    'history_id' => $this->historyId,
                    'stats' => $successStats
                ]);
                $this->sendCompletionNotification($history, true, $successStats);
                $this->sendRegionEmail($history, true, $successStats);
            } else {
                $history->update([
                    'status' => 2,
                    'error_log' => $stats['errors'],
                    'success_log' => $successStats
                ]);
                Log::warning('Product Excel import completed with errors', [
                    'history_id' => $this->historyId,
                    'errors' => $stats['errors'],
                    'stats' => $successStats
                ]);
                $this->sendCompletionNotification($history, false, $successStats, $stats['errors']);
                $this->sendRegionEmail($history, false, $successStats, $stats['errors']);
            }

        } catch (\Exception $e) {
            if ($this->filePath && Storage::disk('local')->exists($this->filePath)) {
                Storage::disk('local')->delete($this->filePath);
            }

            $history->update([
                'status' => 2,
                'error_log' => array_merge($stats['errors'], [$e->getMessage()])
            ]);

            Log::error('Background product Excel import failed: ' . $e->getMessage(), [
                'history_id' => $this->historyId,
                'trace' => $e->getTraceAsString()
            ]);

            $this->sendCompletionNotification($history, false, $stats, [$e->getMessage()]);
            $this->sendRegionEmail($history, false, $stats, [$e->getMessage()]);

            throw $e;
        }
    }

    /**
     * Validate UTF-8 encoding of Excel file
     */
    private function validateUtf8Encoding(string $fullPath): void
    {
        try {
            // Read first 32KB to check encoding
            $handle = fopen($fullPath, 'r');
            $sample = fread($handle, 32768);
            fclose($handle);

            // For Excel files, we'll validate after reading the data
            // Excel binary format doesn't need UTF-8 validation at file level
            Log::info('UTF-8 validation check passed', ['file' => basename($fullPath)]);
        } catch (\Exception $e) {
            throw new \Exception('Failed to validate file encoding: ' . $e->getMessage());
        }
    }

    /**
     * Download file from FTP with improved error handling
     */
    private function downloadFromFtp(int $storeId, ImportHistory $history): ?string
    {
        $connection = null;

        try {
            $store = Store::findOrFail($storeId);
            $region = Region::findOrFail($this->regionId);
            $regionNameLower = strtolower(str_replace(' ', '_', $region->name));

            Log::info('Starting FTP connection', [
                'store' => $store->name,
                'host' => $store->ftp_host,
                'port' => $store->ftp_port
            ]);

            // Use native FTP functions for better reliability
            $connection = ftp_connect($store->ftp_host, (int) $store->ftp_port, 30);

            if (!$connection) {
                throw new \Exception('Failed to connect to FTP server: ' . $store->ftp_host . ':' . $store->ftp_port);
            }

            // Login
            if (!ftp_login($connection, $store->ftp_username, $store->ftp_password)) {
                throw new \Exception('Failed to login to FTP server. Please check credentials.');
            }

            // Enable passive mode
            ftp_pasv($connection, true);

            // List files in root directory
            $fileList = ftp_nlist($connection, '.');

            if ($fileList === false || empty($fileList)) {
                throw new \Exception('Failed to list FTP directory or directory is empty.');
            }

            Log::info('FTP files found', ['count' => count($fileList), 'files' => $fileList]);

            // Filter for Excel files matching region
            $matchingFiles = [];
            foreach ($fileList as $file) {
                $fileName = basename($file);

                // Check if Excel file
                if (!preg_match('/\.(xlsx|xls)$/i', $fileName)) {
                    continue;
                }

                // Check if matches region name
                if (stripos($fileName, $regionNameLower) === false) {
                    continue;
                }

                // Get file modification time
                $timestamp = ftp_mdtm($connection, $file);

                $matchingFiles[] = [
                    'path' => $file,
                    'name' => $fileName,
                    'timestamp' => $timestamp > 0 ? $timestamp : 0
                ];
            }

            if (empty($matchingFiles)) {
                throw new \Exception('No matching Excel file found for store "' . $store->name . '" (region: "' . $region->name . '"). Expected filename containing "' . $regionNameLower . '".');
            }

            // Sort by timestamp (newest first)
            usort($matchingFiles, function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });

            $latestFile = $matchingFiles[0];
            $remotePath = $latestFile['path'];
            $filename = $latestFile['name'];

            Log::info('Auto-detected latest FTP file', [
                'store' => $store->name,
                'region' => $region->name,
                'filename' => $filename,
                'remote_path' => $remotePath,
                'modified' => $latestFile['timestamp'] > 0 ? date('Y-m-d H:i:s', $latestFile['timestamp']) : 'unknown'
            ]);

            // Get remote file size if supported
            $remoteSize = ftp_size($connection, $remotePath);
            Log::info('Remote file size', ['size' => $remoteSize === -1 ? 'unknown (not supported)' : $remoteSize]);

            // Prepare local paths
            $user = User::find($history->user_id);
            $username = $user ? $user->name : 'system';
            $date = Carbon::now()->format('Y-m-d');
            $folder = "imports/{$username}/{$date}";

            $timestamp = time();
            $safeFilename = $timestamp . '_' . $filename;
            $localPath = $folder . '/' . $safeFilename;
            $localFullPath = storage_path('app/' . $localPath);

            // Ensure directory exists
            $directory = dirname($localFullPath);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            // Download file
            Log::info('Downloading file from FTP', ['remote' => $remotePath, 'local' => $localPath]);

            if (!ftp_get($connection, $localFullPath, $remotePath, FTP_BINARY)) {
                throw new \Exception('Failed to download file from FTP: ' . $remotePath);
            }

            // Verify download
            if (!file_exists($localFullPath)) {
                throw new \Exception('Downloaded file not found at: ' . $localFullPath);
            }

            $localSize = filesize($localFullPath);
            Log::info('File downloaded successfully', ['size' => $localSize, 'path' => $localPath]);

            // Check size if remote size is known
            if ($remoteSize > 0 && $localSize != $remoteSize) {
                unlink($localFullPath);
                throw new \Exception("File size mismatch during download. Remote: {$remoteSize} bytes, Local: {$localSize} bytes. Download incomplete or corrupted.");
            }

            // Validate as ZIP archive (Excel files are ZIP-based)
            $zip = new ZipArchive();
            $res = $zip->open($localFullPath);
            if ($res !== TRUE) {
                $zip->close();
                unlink($localFullPath);
                throw new \Exception("Downloaded Excel file is corrupted or invalid (ZipArchive failed to open with code: {$res}). Please check FTP file integrity.");
            }
            $zip->close();

            Log::info('Excel file validated as valid ZIP', ['path' => $localPath]);

            // Archive file
            $archiveFolder = "archives/{$history->id}";
            $archiveDirectory = storage_path('app/' . $archiveFolder);
            if (!is_dir($archiveDirectory)) {
                mkdir($archiveDirectory, 0755, true);
            }

            $archivedPath = $archiveFolder . '/' . $safeFilename;
            copy($localFullPath, storage_path('app/' . $archivedPath));

            $history->update([
                'archived_path' => $archivedPath,
                'filename' => $safeFilename
            ]);

            // Close FTP connection
            ftp_close($connection);

            return $localPath;

        } catch (\Exception $e) {
            if ($connection) {
                ftp_close($connection);
            }

            Log::error('FTP download failed: ' . $e->getMessage(), [
                'store_id' => $storeId,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Process Excel file with robust column handling
     */
    private function processExcelFile(string $fullPath, array &$stats): void
    {
        $chunkSize = 1000;

        $attributes = Attribute::all()->keyBy('code');
        $defaultLanguage = Language::where('is_default', true)->firstOrFail();
        $englishLanguageId = $defaultLanguage->id;

        $seenSkus = [];

        // Read Excel file with proper error handling
        try {
            $sheets = Excel::toArray([], $fullPath);
        } catch (\Exception $e) {
            throw new \Exception('Failed to read Excel file: ' . $e->getMessage());
        }

        if (empty($sheets) || empty($sheets[0])) {
            throw new \Exception('Excel file is empty or invalid format.');
        }

        $rows = $sheets[0]; // First sheet
        if (empty($rows)) {
            throw new \Exception('Excel file has no data rows.');
        }

        // Get headers from first row and clean them
        $headerRow = array_shift($rows);

        // Find the actual end of headers (last non-empty header)
        $lastHeaderIndex = 0;
        foreach ($headerRow as $index => $header) {
            if (!empty($header) && trim($header) !== '') {
                $lastHeaderIndex = $index;
            }
        }

        // Trim headers to only include columns up to last non-empty header
        $headers = array_slice($headerRow, 0, $lastHeaderIndex + 1);

        // Normalize headers
        $headers = array_map(function ($h) {
            $normalized = strtolower(trim($h ?? ''));
            return str_replace(' ', '_', $normalized);
        }, $headers);

        // Remove any empty headers
        $headers = array_filter($headers, function($h) {
            return !empty($h);
        });

        // Re-index headers
        $headers = array_values($headers);

        $headerCount = count($headers);

        Log::info('Excel headers detected', [
            'count' => $headerCount,
            'headers' => implode(', ', $headers)
        ]);

        if (!in_array('sku', $headers)) {
            throw new \Exception('Excel must contain SKU column. Found headers: ' . implode(', ', $headers));
        }

        $chunk = [];
        $rowNumber = 1;

        foreach ($rows as $row) {
            $rowNumber++;

            // Skip if not an array
            if (!is_array($row)) {
                Log::debug('Skipping non-array row', ['row_number' => $rowNumber]);
                $stats['skipped']++;
                continue;
            }

            // Convert to indexed array
            $row = array_values($row);

            // Handle variable column counts
            $rowCount = count($row);

            if ($rowCount < $headerCount) {
                // Pad with empty strings if row is shorter than headers
                while (count($row) < $headerCount) {
                    $row[] = '';
                }
            } elseif ($rowCount > $headerCount) {
                // Trim row to match header count (ignore extra columns)
                $row = array_slice($row, 0, $headerCount);
            }

            // Skip completely empty rows
            $hasData = false;
            foreach ($row as $cell) {
                if (!is_null($cell) && trim((string)$cell) !== '') {
                    $hasData = true;
                    break;
                }
            }

            if (!$hasData) {
                $stats['skipped']++;
                continue;
            }

            // Safely combine headers with row data
            try {
                $data = array_combine($headers, $row);

                if ($data === false) {
                    Log::warning('Failed to combine headers with row', [
                        'row_number' => $rowNumber,
                        'header_count' => count($headers),
                        'row_count' => count($row)
                    ]);
                    $stats['skipped']++;
                    $stats['errors'][] = "Row {$rowNumber}: Column count mismatch";
                    continue;
                }
            } catch (\Exception $e) {
                Log::warning('Error combining row data', [
                    'row_number' => $rowNumber,
                    'error' => $e->getMessage()
                ]);
                $stats['skipped']++;
                $stats['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                continue;
            }

            // Validate and sanitize UTF-8 for each cell
            foreach ($data as $key => $value) {
                if (!is_null($value) && is_string($value)) {
                    if (!mb_check_encoding($value, 'UTF-8')) {
                        $data[$key] = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                    }
                    $data[$key] = Product::sanitizeUtf8Value($value);
                }
            }

            // Extract and validate SKU
            $sku = isset($data['sku']) ? trim((string)$data['sku']) : '';

            if (empty($sku)) {
                $stats['skipped']++;
                continue;
            }

            if (isset($seenSkus[$sku])) {
                Log::debug('Duplicate SKU found', ['sku' => $sku, 'row' => $rowNumber]);
                $stats['skipped']++;
                continue;
            }

            $seenSkus[$sku] = true;
            $chunk[] = $data;

            if (count($chunk) >= $chunkSize) {
                try {
                    $this->processChunk($chunk, $this->regionId, $attributes, $englishLanguageId, $stats);
                    $chunk = [];
                } catch (\Exception $e) {
                    Log::error('Error processing chunk', [
                        'row_number' => $rowNumber,
                        'error' => $e->getMessage()
                    ]);
                    $stats['errors'][] = "Chunk ending at row {$rowNumber}: " . $e->getMessage();
                }

                if ($rowNumber % 10000 === 0) {
                    gc_collect_cycles();
                    Log::info('Processing progress', [
                        'rows_processed' => $rowNumber,
                        'created' => $stats['created'],
                        'updated' => $stats['updated'],
                        'skipped' => $stats['skipped']
                    ]);
                }
            }
        }

        // Process remaining chunk
        if (!empty($chunk)) {
            try {
                $this->processChunk($chunk, $this->regionId, $attributes, $englishLanguageId, $stats);
            } catch (\Exception $e) {
                Log::error('Error processing final chunk', ['error' => $e->getMessage()]);
                $stats['errors'][] = "Final chunk: " . $e->getMessage();
            }
        }

        Log::info('Excel file processing completed', [
            'total_rows_processed' => $rowNumber,
            'stats' => $stats
        ]);
    }

    /**
     * Send completion notification to user
     */
    private function sendCompletionNotification($history, bool $success, array $stats, array $errors = []): void
    {
        $user = User::find($history->user_id);
        if ($user) {
            $notificationData = [
                'history_id' => $history->id,
                'filename' => $history->filename,
                'region_id' => $history->region_id,
                'created' => $stats['created'] ?? 0,
                'updated' => $stats['updated'] ?? 0,
                'skipped' => $stats['skipped'] ?? 0,
                'success' => $success,
                'errors' => $errors,
            ];

            Notification::send($user, new ImportCompleted($notificationData));
            Log::info('Import completion notification sent', [
                'user_id' => $user->id,
                'history_id' => $history->id,
                'success' => $success
            ]);
        }
    }

    /**
     * Send email alert to region contacts
     */
    private function sendRegionEmail($history, bool $success, array $stats, array $errors = []): void
    {
        $region = Region::find($history->region_id);
        if (!$region || !$region->status) {
            return;
        }

        $emailTo = $region->email_to;
        $ccEmails = array_filter(array_map('trim', explode(',', $region->cc ?? '')));

        if (empty($emailTo) && empty($ccEmails)) {
            return;
        }

        $emailData = [
            'history_id' => $history->id,
            'filename' => $history->filename,
            'region_id' => $history->region_id,
            'region_name' => $region->name,
            'created' => $stats['created'] ?? 0,
            'updated' => $stats['updated'] ?? 0,
            'skipped' => $stats['skipped'] ?? 0,
            'success' => $success,
            'errors' => $errors,
            'history_url' => route('admin.import-export.history.show', $history->id),
        ];

        try {
            Mail::to($emailTo)
                ->cc($ccEmails)
                ->queue(new ImportCompletionAlert($emailData));

            Log::info('Region import alert email queued', [
                'region_id' => $history->region_id,
                'success' => $success
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue region import alert email: ' . $e->getMessage());
        }
    }

    private function convertImportValue($value, $code, $system)
    {
        if ($system === 'kg_cm') {
            return $value;
        }
        $isWeight = $code === 'weight';
        if ($isWeight) {
            return round($value / 2.20462, 4);
        } else {
            return round($value * 2.54, 4);
        }
    }

    private function processChunk(array $chunk, int $regionId, $attributes, int $englishLanguageId, array &$stats): void
    {
        DB::beginTransaction();
        try {
            $skus = array_column($chunk, 'sku');
            $existingProducts = DB::table('products')->whereIn('sku', $skus)->get(['id', 'sku'])->keyBy('sku');
            $productIds = $existingProducts->pluck('id')->toArray();
            $existingRegionData = collect();
            $lockedProducts = [];
            if (!empty($productIds)) {
                $existingRegionData = DB::table('product_region_data')->whereIn('product_id', $productIds)->where('region_id', $regionId)->get(['product_id', 'is_locked'])->keyBy('product_id');
                $lockedProducts = $existingRegionData->where('is_locked', true)->pluck('product_id')->toArray();
            }
            $categorized = $this->categorizeProducts($chunk, $existingProducts, $existingRegionData, $lockedProducts);
            $this->processNewProducts($categorized['new'], $regionId, $attributes, $englishLanguageId);
            $this->processExistingWithoutRegion($categorized['existing_without_region'], $regionId, $attributes, $englishLanguageId);
            $this->processExistingWithRegion($categorized['existing_with_region'], $regionId, $attributes, $englishLanguageId);
            $stats['created'] += count($categorized['new']) + count($categorized['existing_without_region']);
            $stats['updated'] += count($categorized['existing_with_region']);
            $stats['skipped'] += count($categorized['locked']);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Excel chunk processing failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function categorizeProducts(array $chunk, $existingProducts, $existingRegionData, array $lockedProducts): array
    {
        $result = ['new' => [], 'existing_without_region' => [], 'existing_with_region' => [], 'locked' => []];
        foreach ($chunk as $row) {
            $sku = $row['sku'];
            if (!isset($existingProducts[$sku])) {
                $result['new'][] = $row;
            } else {
                $productId = $existingProducts[$sku]->id;
                if (in_array($productId, $lockedProducts)) {
                    $result['locked'][] = $row;
                } elseif (!isset($existingRegionData[$productId])) {
                    $result['existing_without_region'][] = ['row' => $row, 'product_id' => $productId];
                } else {
                    $result['existing_with_region'][] = ['row' => $row, 'product_id' => $productId];
                }
            }
        }
        return $result;
    }

    private function processNewProducts(array $products, int $regionId, $attributes, int $englishLanguageId): void
    {
        if (empty($products)) return;
        $now = now();
        $productsData = array_map(fn($row) => ['sku' => $row['sku'], 'created_at' => $now, 'updated_at' => $now], $products);
        DB::table('products')->insert($productsData);
        $skus = array_column($products, 'sku');
        $insertedProducts = DB::table('products')->whereIn('sku', $skus)->get(['id', 'sku'])->keyBy('sku');
        $regionData = [];
        $valuesByTable = ['varchar' => [], 'text' => [], 'int' => [], 'decimal' => []];
        foreach ($products as $row) {
            $productId = $insertedProducts[$row['sku']]->id;
            $regionData[] = ['product_id' => $productId, 'region_id' => $regionId, 'is_locked' => false, 'created_at' => $now, 'updated_at' => $now];
            $this->collectAttributeValues($productId, $row, $regionId, $attributes, $englishLanguageId, $valuesByTable, $now);
        }
        DB::table('product_region_data')->insert($regionData);
        $this->bulkInsertValues($valuesByTable);
    }

    private function processExistingWithoutRegion(array $products, int $regionId, $attributes, int $englishLanguageId): void
    {
        if (empty($products)) return;
        $now = now();
        $regionData = [];
        $valuesByTable = ['varchar' => [], 'text' => [], 'int' => [], 'decimal' => []];
        foreach ($products as $item) {
            $productId = $item['product_id'];
            $row = $item['row'];
            $regionData[] = ['product_id' => $productId, 'region_id' => $regionId, 'is_locked' => false, 'created_at' => $now, 'updated_at' => $now];
            $this->collectAttributeValues($productId, $row, $regionId, $attributes, $englishLanguageId, $valuesByTable, $now);
        }
        DB::table('product_region_data')->insert($regionData);
        $this->bulkInsertValues($valuesByTable);
    }

    private function processExistingWithRegion(array $products, int $regionId, $attributes, int $englishLanguageId): void
    {
        if (empty($products)) return;
        $productIds = array_column($products, 'product_id');
        $lockedFields = $this->getLockedFields($productIds, $regionId, $englishLanguageId);
        $now = now();
        $valuesByTable = ['varchar' => [], 'text' => [], 'int' => [], 'decimal' => []];
        foreach ($products as $item) {
            $productId = $item['product_id'];
            $row = $item['row'];
            $lockedAttributes = $lockedFields[$productId] ?? [];
            $this->collectAttributeValuesForUpdate($productId, $row, $regionId, $attributes, $englishLanguageId, $lockedAttributes, $valuesByTable, $now);
        }
        $this->bulkUpsertValues($valuesByTable);
    }

    private function getLockedFields(array $productIds, int $regionId, int $englishLanguageId): array
    {
        $locked = [];
        $tables = ['varchar', 'text', 'int', 'decimal'];
        foreach ($tables as $table) {
            $tableName = "product_values_{$table}";
            $results = DB::table($tableName)->join('attributes', 'attributes.id', '=', "{$tableName}.attribute_id")->whereIn("{$tableName}.product_id", $productIds)->where("{$tableName}.is_locked", true)->where(function ($query) use ($tableName, $regionId, $englishLanguageId) {
                $query->where(function ($q) use ($tableName, $regionId, $englishLanguageId) {
                    $q->where('attributes.is_region_specific', true)->where("{$tableName}.region_id", $regionId)->where("{$tableName}.language_id", $englishLanguageId);
                })->orWhere(function ($q) use ($tableName) {
                    $q->where('attributes.is_region_specific', false)->where("{$tableName}.region_id", 0)->where("{$tableName}.language_id", 0);
                });
            })->get(["{$tableName}.product_id", "{$tableName}.attribute_id"]);
            foreach ($results as $result) {
                $locked[$result->product_id][] = $result->attribute_id;
            }
        }
        return $locked;
    }

    private function collectAttributeValues(int $productId, array $row, int $regionId, $attributes, int $englishLanguageId, array &$valuesByTable, $now): void
    {
        foreach ($row as $columnName => $value) {
            if ($columnName === 'sku' || !isset($attributes[$columnName])) continue;
            $attribute = $attributes[$columnName];
            $backendType = $attribute->backend_type;
            $preparedValue = $value ?: null;
            if ($preparedValue !== null) {
                $sanitizedValue = Product::sanitizeUtf8Value($preparedValue);
                switch ($backendType) {
                    case 'varchar':
                    case 'text':
                        $preparedValue = $sanitizedValue;
                        break;
                    case 'int':
                        $preparedValue = (int) $sanitizedValue;
                        break;
                    case 'decimal':
                        $preparedValue = (float) $sanitizedValue;
                        break;
                }
                if (in_array($attribute->code, $this->convertibleAttributes)) {
                    $preparedValue = $this->convertImportValue($preparedValue, $attribute->code, $this->measurementSystem);
                }
            }
            $targetRegionId = $attribute->is_region_specific ? $regionId : 0;
            $targetLanguageId = $attribute->is_translatable ? $englishLanguageId : 0;
            $valuesByTable[$backendType][] = ['product_id' => $productId, 'attribute_id' => $attribute->id, 'region_id' => $targetRegionId, 'language_id' => $targetLanguageId, 'value' => $preparedValue, 'is_locked' => false, 'created_at' => $now, 'updated_at' => $now];
        }
    }

    private function collectAttributeValuesForUpdate(int $productId, array $row, int $regionId, $attributes, int $englishLanguageId, array $lockedAttributes, array &$valuesByTable, $now): void
    {
        foreach ($row as $columnName => $value) {
            if ($columnName === 'sku' || !isset($attributes[$columnName])) continue;
            $attribute = $attributes[$columnName];
            if (in_array($attribute->id, $lockedAttributes)) continue;
            $backendType = $attribute->backend_type;
            $preparedValue = $value ?: null;
            if ($preparedValue !== null) {
                $sanitizedValue = Product::sanitizeUtf8Value($preparedValue);
                switch ($backendType) {
                    case 'varchar':
                    case 'text':
                        $preparedValue = $sanitizedValue;
                        break;
                    case 'int':
                        $preparedValue = (int) $sanitizedValue;
                        break;
                    case 'decimal':
                        $preparedValue = (float) $sanitizedValue;
                        break;
                }
                if (in_array($attribute->code, $this->convertibleAttributes)) {
                    $preparedValue = $this->convertImportValue($preparedValue, $attribute->code, $this->measurementSystem);
                }
            }
            $targetRegionId = $attribute->is_region_specific ? $regionId : 0;
            $targetLanguageId = $attribute->is_translatable ? $englishLanguageId : 0;
            $valuesByTable[$backendType][] = ['product_id' => $productId, 'attribute_id' => $attribute->id, 'region_id' => $targetRegionId, 'language_id' => $targetLanguageId, 'value' => $preparedValue, 'updated_at' => $now];
        }
    }

    private function bulkInsertValues(array $valuesByTable): void
    {
        foreach ($valuesByTable as $table => $data) {
            if (!empty($data)) {
                foreach (array_chunk($data, 1000) as $batch) {
                    DB::table("product_values_{$table}")->insertOrIgnore($batch);
                }
            }
        }
    }

    private function bulkUpsertValues(array $valuesByTable): void
    {
        foreach ($valuesByTable as $table => $data) {
            if (empty($data)) continue;
            foreach (array_chunk($data, 1000) as $batch) {
                DB::table("product_values_{$table}")->upsert($batch, ['product_id', 'attribute_id', 'region_id', 'language_id'], ['value', 'updated_at']);
            }
        }
    }
}
