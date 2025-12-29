<?php

namespace App\Jobs;

use App\Models\PriceStockRegion;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Manufacturer;
use App\Models\Condition;
use App\Models\CurrentPriceStock;
use App\Models\PriceStockHistory;
use App\Models\ImportHistory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Carbon\Carbon;

class ProcessPriceStockFtpImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 7200;
    public $tries = 1;

    protected $priceStockRegionId;
    protected $historyId;
    protected $historical;

    public function __construct($priceStockRegionId, $historyId, $historical = false)
    {
        $this->priceStockRegionId = $priceStockRegionId;
        $this->historyId = $historyId;
        $this->historical = $historical;
    }

    public function handle()
    {
        $history = ImportHistory::find($this->historyId);
        $priceStockRegion = PriceStockRegion::with('ftpSource')->findOrFail($this->priceStockRegionId);
        $ftpSource = $priceStockRegion->ftpSource;

        try {
            Log::info("Starting Price Stock FTP import", [
                'region' => $priceStockRegion->name,
                'ftp_source' => $ftpSource?->name ?? 'Unknown',
                'historical' => $this->historical ? 'yes' : 'no'
            ]);

            if ($this->historical) {
                $files = $this->getAllHistoricalFiles($ftpSource);

                if (empty($files)) {
                    $message = "No historical files matching pattern (*_inventory_ftp.xlsx) found on FTP for region: {$priceStockRegion->name}";
                    Log::warning($message);
                    if ($history) {
                        $history->update(['status' => 2, 'logs' => json_encode(['error' => $message])]);
                    }
                    return; // Don't throw exception — just log and finish
                }

                usort($files, fn($a, $b) => $a['datetime'] <=> $b['datetime']);

                $processedFiles = [];
                $totalRows = 0;

                foreach ($files as $fileInfo) {
                    $data = $this->parseExcelFile($fileInfo['path']);
                    if (!empty($data)) {
                        $this->importPriceStockData($data, $priceStockRegion->id, $fileInfo['datetime']);
                        $totalRows += count($data);
                        $processedFiles[] = $fileInfo['filename'];
                    }
                    @unlink($fileInfo['path']);
                }

                Log::info("Historical import completed successfully", [
                    'region' => $priceStockRegion->name,
                    'files_processed' => count($processedFiles),
                    'total_rows' => $totalRows,
                    'files' => $processedFiles
                ]);

                if ($history) {
                    $history->update([
                        'status' => 1,
                        'logs' => json_encode([
                            'message' => 'Historical import completed',
                            'files' => $processedFiles,
                            'rows' => $totalRows
                        ])
                    ]);
                }
            } else {
                $latestFile = $this->downloadLatestFile($ftpSource);

                if (!$latestFile) {
                    $message = "No latest inventory file found on FTP for region: {$priceStockRegion->name}";
                    Log::warning($message);
                    if ($history) {
                        $history->update(['status' => 2, 'logs' => json_encode(['error' => $message])]);
                    }
                    return;
                }

                $data = $this->parseExcelFile($latestFile['path']);
                if (empty($data)) {
                    @unlink($latestFile['path']);
                    throw new \Exception("No valid data in latest file: {$latestFile['filename']}");
                }

                $this->importPriceStockData($data, $priceStockRegion->id);

                if ($history) {
                    $history->update([
                        'status' => 1,
                        'logs' => json_encode(['message' => 'Latest import completed', 'rows' => count($data), 'file' => $latestFile['filename']])
                    ]);
                }

                @unlink($latestFile['path']);
            }

            Log::info("Price Stock FTP import finished successfully");

        } catch (\Exception $e) {
            Log::error("Price Stock FTP import failed: " . $e->getMessage());
            if ($history) {
                $history->update(['status' => 2, 'logs' => json_encode(['error' => $e->getMessage()])]);
            }
        }
    }

    // ================================================================
    // LATEST FILE
    // ================================================================
    private function downloadLatestFile($ftpSource)
    {
        $protocol = strtolower($ftpSource->protocol ?? 'ftp');
        $host = $ftpSource->host;
        $port = $ftpSource->port ?? ($protocol === 'sftp' ? 22 : 21);
        $username = $ftpSource->username;
        $password = $ftpSource->password;

        if ($protocol === 'ftp') {
            return $this->downloadLatestViaFtp($host, $port, $username, $password);
        } elseif ($protocol === 'sftp') {
            return $this->downloadLatestViaSftp($host, $port, $username, $password);
        }
        throw new \Exception("Unsupported protocol: {$protocol}");
    }

    private function downloadLatestViaFtp($host, $port, $username, $password)
    {
        $conn = ftp_connect($host, $port, 30) or throw new \Exception("FTP connect failed");
        ftp_login($conn, $username, $password) or throw new \Exception("FTP login failed");
        ftp_pasv($conn, true);

        $files = ftp_nlist($conn, '.') ?: [];
        $matching = $this->getInventoryFiles($files);

        if (empty($matching)) {
            ftp_close($conn);
            return null;
        }

        // Sort by modification time (newest first)
        $latest = null;
        $latestTime = 0;
        foreach ($matching as $file) {
            $mtime = ftp_mdtm($conn, $file);
            if ($mtime != -1 && $mtime > $latestTime) {
                $latestTime = $mtime;
                $latest = $file;
            }
        }
        if (!$latest) $latest = $matching[0]; // fallback

        $localPath = storage_path('app/temp/' . time() . '_' . basename($latest));
        @mkdir(dirname($localPath), 0755, true);
        ftp_get($conn, $localPath, $latest, FTP_BINARY);
        ftp_close($conn);

        return ['path' => $localPath, 'filename' => basename($latest)];
    }

    private function downloadLatestViaSftp($host, $port, $username, $password)
    {
        if (!class_exists('\phpseclib3\Net\SFTP')) {
            throw new \Exception("phpseclib3 required for SFTP");
        }
        $sftp = new \phpseclib3\Net\SFTP($host, $port);
        $sftp->login($username, $password) or throw new \Exception("SFTP login failed");

        $files = $sftp->nlist('.') ?: [];
        $matching = $this->getInventoryFiles($files);
        if (empty($matching)) return null;

        $latest = $matching[0]; // No reliable mtime, take first

        $contents = $sftp->get($latest);
        $localPath = storage_path('app/temp/' . time() . '_' . basename($latest));
        @mkdir(dirname($localPath), 0755, true);
        file_put_contents($localPath, $contents);

        return ['path' => $localPath, 'filename' => basename($latest)];
    }

    // ================================================================
    // HISTORICAL FILES
    // ================================================================
    private function getAllHistoricalFiles($ftpSource)
    {
        $protocol = strtolower($ftpSource->protocol ?? 'ftp');
        $host = $ftpSource->host;
        $port = $ftpSource->port ?? ($protocol === 'sftp' ? 22 : 21);
        $username = $ftpSource->username;
        $password = $ftpSource->password;

        if ($protocol === 'ftp') {
            return $this->downloadAllViaFtp($host, $port, $username, $password);
        } elseif ($protocol === 'sftp') {
            return $this->downloadAllViaSftp($host, $port, $username, $password);
        }
        throw new \Exception("Unsupported protocol");
    }

    private function downloadAllViaFtp($host, $port, $username, $password)
    {
        $conn = ftp_connect($host, $port, 30) or throw new \Exception("FTP connect failed");
        ftp_login($conn, $username, $password) or throw new \Exception("FTP login failed");
        ftp_pasv($conn, true);

        $files = ftp_nlist($conn, '.') ?: [];
        $inventoryFiles = $this->getInventoryFiles($files);
        $downloaded = [];

        foreach ($inventoryFiles as $file) {
            $datetime = $this->parseDatetimeFromFilename(basename($file));
            if (!$datetime) {
                Log::info("Skipping file (no date): " . basename($file));
                continue;
            }

            $localPath = storage_path('app/temp/hist_' . time() . '_' . basename($file));
            @mkdir(dirname($localPath), 0755, true);

            if (ftp_get($conn, $localPath, $file, FTP_BINARY)) {
                $downloaded[] = [
                    'path' => $localPath,
                    'datetime' => $datetime,
                    'filename' => basename($file)
                ];
            }
        }

        ftp_close($conn);
        return $downloaded;
    }

    private function downloadAllViaSftp($host, $port, $username, $password)
    {
        if (!class_exists('\phpseclib3\Net\SFTP')) throw new \Exception("phpseclib3 required");
        $sftp = new \phpseclib3\Net\SFTP($host, $port);
        $sftp->login($username, $password) or throw new \Exception("SFTP login failed");

        $files = $sftp->nlist('.') ?: [];
        $inventoryFiles = $this->getInventoryFiles($files);
        $downloaded = [];

        foreach ($inventoryFiles as $file) {
            $datetime = $this->parseDatetimeFromFilename($file);
            if (!$datetime) continue;

            $contents = $sftp->get($file);
            $localPath = storage_path('app/temp/hist_' . time() . '_' . $file);
            @mkdir(dirname($localPath), 0755, true);
            file_put_contents($localPath, $contents);

            $downloaded[] = [
                'path' => $localPath,
                'datetime' => $datetime,
                'filename' => $file
            ];
        }

        return $downloaded;
    }

    // ================================================================
    // HELPERS
    // ================================================================
    private function getInventoryFiles($files)
    {
        return array_filter($files, function ($file) {
            return preg_match('/\d{2}\.\d{2}\.\d{4},\d{2}\.\d{2}\.(am|pm)_inventory_ftp\.xlsx$/i', $file) ||
                   preg_match('/_inventory_ftp\.xlsx$/i', $file);
        });
    }

    private function parseDatetimeFromFilename($filename)
    {
        if (preg_match('/(\d{2})\.(\d{2})\.(\d{4}),(\d{2})\.(\d{2})\.(am|pm)_inventory_ftp\.xlsx$/i', $filename, $m)) {
            [$day, $month, $year, $hour, $minute, $ampm] = [$m[1], $m[2], $m[3], $m[4], $m[5], strtolower($m[6])];

            $hour24 = $hour == 12 ? ($ampm === 'am' ? 0 : 12) : ($ampm === 'pm' ? $hour + 12 : $hour);

            return Carbon::createFromFormat('Y-m-d H:i:s', "$year-$month-$day $hour24:$minute:00");
        }
        return null;
    }

    private function parseExcelFile($filePath)
    {
        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray();

        if (count($rows) < 2) return [];

        $headers = array_map(fn($h) => strtolower(trim(str_replace([' ', '-'], '_', $h))), $rows[0]);
        $data = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = array_combine($headers, $rows[$i] ?? []);

            $sku = trim($row['sku'] ?? $row['partno'] ?? $row['part_no'] ?? '');
            $vendor = trim($row['vendor'] ?? 'Unknown');
            $manufacturer = trim($row['manufacturer'] ?? $row['mfg'] ?? 'Unknown');
            $condition = trim($row['condition'] ?? 'New');
            $qty = (int)($row['qty'] ?? $row['quantity'] ?? $row['stock'] ?? 0);
            $cost = isset($row['cost']) ? (float)$row['cost'] : null;
            $price = (float)($row['price'] ?? 0);

            if (empty($sku) || $price <= 0) continue;

            $data[] = compact('sku', 'vendor', 'manufacturer', 'condition', 'qty', 'cost', 'price');
        }

        return $data;
    }

    private function importPriceStockData($data, $priceStockRegionId, $date = null)
    {
        $date = $date ? Carbon::instance($date) : Carbon::now();
        $recordedDate = $date->toDateString();

        foreach (array_chunk($data, 500) as $chunk) {
            DB::transaction(function () use ($chunk, $priceStockRegionId, $recordedDate, $date) {
                foreach ($chunk as $row) {
                    try {
                        $vendor = Vendor::firstOrCreate(['name' => $row['vendor']]);
                        $manufacturer = Manufacturer::firstOrCreate(['name' => $row['manufacturer']]);
                        $condition = Condition::firstOrCreate(['name' => $row['condition']]);

                        $product = Product::updateOrCreate(
                            ['sku' => $row['sku']],
                            ['manufacturer_id' => $manufacturer->id]
                        );

                        CurrentPriceStock::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'price_stock_region_id' => $priceStockRegionId,
                                'vendor_id' => $vendor->id,
                            ],
                            [
                                'manufacturer_id' => $manufacturer->id,
                                'condition_id' => $condition->id,
                                'qty' => $row['qty'],
                                'cost' => $row['cost'],
                                'price' => $row['price'],
                                'last_updated' => $date,
                            ]
                        );

                        PriceStockHistory::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'price_stock_region_id' => $priceStockRegionId,
                                'vendor_id' => $vendor->id,
                                'recorded_date' => $recordedDate,
                            ],
                            [
                                'manufacturer_id' => $manufacturer->id,
                                'condition_id' => $condition->id,
                                'qty' => $row['qty'],
                                'cost' => $row['cost'],
                                'price' => $row['price'],
                                'created_at' => $date,
                                'updated_at' => $date,
                            ]
                        );
                    } catch (\Exception $e) {
                        Log::error("Row error", ['row' => $row, 'error' => $e->getMessage()]);
                    }
                }
            });
        }
    }
}
