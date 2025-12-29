<?php
// app/Jobs/ProcessImageCsvImport.php (Updated: Added region_id, is_canonical logic, source_url, media_status to product_media upsert; optimized canonical assignment per SKU/region)
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\ImportHistory;
use App\Models\User;
use App\Models\Region;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ImportCompleted; // Reuse, adapt data
use Illuminate\Support\Facades\Mail;
use App\Mail\ImportCompletionAlert; // Reuse, adapt data

class ProcessImageCsvImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 min for image downloads
    public $tries = 3;

    protected $filePath;
    protected $regionId;
    protected $historyId;

    public function __construct($filePath, $regionId, $historyId)
    {
        $this->filePath = $filePath;
        $this->regionId = $regionId;
        $this->historyId = $historyId;
    }

    public function handle()
    {
        $history = ImportHistory::find($this->historyId);
        if (!$history) {
            Log::error('History not found for image CSV import', ['history_id' => $this->historyId]);
            return;
        }

        // Set In Progress
        $history->update(['status' => 3]); // In Progress

        Log::info('Image CSV import job started', ['history_id' => $this->historyId]);

        $fullPath = storage_path('app/' . $this->filePath);
        if (!file_exists($fullPath)) {
            Log::error('Import file not found: ' . $fullPath);
            $stats = ['processed' => 0, 'updated' => 0, 'skipped_locked' => 0, 'errors' => ['File not found']];
            $history->update(['status' => 2, 'notes' => json_encode($stats)]);
            $this->sendCompletionNotification($history, false, $stats, $stats['errors']);
            $this->sendRegionEmail($history, false, $stats, $stats['errors']);
            return;
        }

        $stats = [
            'processed' => 0,
            'updated' => 0, // Images added/updated
            'skipped_locked' => 0,
            'errors' => [],
        ];

        try {
            $handle = fopen($fullPath, 'r');
            $headers = fgetcsv($handle);
            if (!$headers || !in_array('sku', $headers) || !in_array('image_url', $headers)) {
                throw new \Exception('CSV must contain "sku" and "image_url" columns');
            }

            // Normalize headers
            $headers = array_map(function ($h) {
                return strtolower(trim(str_replace(' ', '_', $h ?? '')));
            }, $headers);
            $skuIndex = array_search('sku', $headers);
            $urlIndex = array_search('image_url', $headers);

            $rowNumber = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                if (empty(array_filter($row))) continue;

                // Pad row if needed
                while (count($row) < count($headers)) $row[] = '';
                $row = array_slice($row, 0, count($headers));

                $sku = trim($row[$skuIndex] ?? '');
                $imageUrlStr = trim($row[$urlIndex] ?? '');
                $imageUrls = array_map('trim', explode(',', str_replace('"', '', $imageUrlStr))); // Split comma, trim quotes
                $imageUrls = array_filter($imageUrls, function($url) { return filter_var($url, FILTER_VALIDATE_URL); });

                if (empty($sku) || empty($imageUrls)) {
                    $stats['errors'][] = "Row {$rowNumber}: Invalid SKU or image URLs";
                    continue;
                }

                $stats['processed']++;

                // Find product by SKU
                $product = Product::where('sku', $sku)->first();
                if (!$product) {
                    $stats['errors'][] = "Row {$rowNumber}: Product not found for SKU {$sku}";
                    continue;
                }

                $productId = $product->id;

                // Check region lock (skip if locked for this region)
                $regionData = DB::table('product_region_data')
                    ->where('product_id', $productId)
                    ->where('region_id', $this->regionId)
                    ->first();

                if ($regionData && $regionData->is_locked == 1) {
                    $stats['skipped_locked']++;
                    Log::info("Skipped locked product images", ['sku' => $sku, 'region_id' => $this->regionId]);
                    continue;
                }

                // Check if existing canonical image for this product/region
                $hasExistingCanonical = DB::table('product_media')
                    ->where('product_id', $productId)
                    ->where('region_id', $this->regionId)
                    ->where('is_canonical', 1)
                    ->exists();

                // Process images (add new without affecting existing; set canonical for first if none exists)
                $imageCount = 0;
                $firstImage = !$hasExistingCanonical; // Flag for first image in batch if no existing canonical
                foreach ($imageUrls as $index => $url) {
                    $mediaPath = $this->downloadImage($url);
                    if ($mediaPath) {
                        // Insert into media_gallery (match existing columns only)
                        $mediaGalleryData = [
                            'file_path' => $mediaPath,
                            'file_hash' => md5_file(storage_path('app/public/' . $mediaPath)), // Compute hash for existing column
                            'filesize' => filesize(storage_path('app/public/' . $mediaPath)),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        // Get dimensions
                        $imageInfo = getimagesize(storage_path('app/public/' . $mediaPath));
                        if ($imageInfo) {
                            $mediaGalleryData['width'] = $imageInfo[0];
                            $mediaGalleryData['height'] = $imageInfo[1];
                        }

                        $mediaGalleryId = DB::table('media_gallery')->insertGetId($mediaGalleryData);

                        // Upsert into product_media (include region_id, is_canonical, source_url, media_status)
                        $isCanonical = $firstImage ? 1 : 0;
                        if ($firstImage) $firstImage = false; // Only first gets canonical

                        DB::table('product_media')->updateOrInsert(
                            [
                                'product_id' => $productId,
                                'media_gallery_id' => $mediaGalleryId,
                                'region_id' => $this->regionId // Added: Region-specific linking
                            ],
                            [
                                'is_canonical' => $isCanonical,
                                'source_url' => $url, // Added: Original source URL
                                'media_status' => 'fetched', // Added: Status as fetched
                                'updated_at' => now()
                            ]
                        );

                        $imageCount++;
                    } else {
                        $stats['errors'][] = "Row {$rowNumber}: Failed to download {$url} for SKU {$sku}";
                    }
                }

                if ($imageCount > 0) {
                    $stats['updated'] += $imageCount;
                }

                // Memory cleanup (minimal for small CSV)
                if ($rowNumber % 100 === 0) {
                    gc_collect_cycles();
                }
            }

            fclose($handle);

            // Cleanup temp CSV
            Storage::disk('local')->delete($this->filePath);

            // Update history
            $history->update([
                'status' => empty($stats['errors']) ? 1 : 2,
                'notes' => json_encode($stats),
            ]);

            $success = empty($stats['errors']);
            Log::info('Image CSV Import Completed', [
                'history_id' => $this->historyId,
                'stats' => $stats,
                'success' => $success
            ]);

            $this->sendCompletionNotification($history, $success, $stats, $stats['errors'] ?? []);
            $this->sendRegionEmail($history, $success, $stats, $stats['errors'] ?? []);

        } catch (\Exception $e) {
            Storage::disk('local')->delete($this->filePath);
            $stats['errors'][] = $e->getMessage();
            $history->update(['status' => 2, 'notes' => json_encode($stats)]);
            Log::error('Image CSV Import Failed', ['error' => $e->getMessage(), 'history_id' => $this->historyId]);
            $this->sendCompletionNotification($history, false, $stats, [$e->getMessage()]);
            $this->sendRegionEmail($history, false, $stats, [$e->getMessage()]);
        }
    }

    private function downloadImage($url)
    {
        try {
            // Use cURL to stream download directly to file (fast, low memory)
            $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
            $filename = time() . '_' . uniqid() . '.' . $extension;
            $path = 'products/images/' . $filename;

            $fullPath = storage_path('app/public/' . $path);
            $dir = dirname($fullPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $ch = curl_init($url);
            $fp = fopen($fullPath, 'wb');
            curl_setopt($ch, CURLOPT_FILE, $fp);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Reduced to 30s for speed
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; ImageImportBot/1.0)');

            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);

            if ($result === false || $httpCode !== 200) {
                if (file_exists($fullPath)) unlink($fullPath);
                return null;
            }

            // Verify file
            if (!file_exists($fullPath) || filesize($fullPath) == 0) {
                if (file_exists($fullPath)) unlink($fullPath);
                return null;
            }

            return $path; // Relative path for public disk
        } catch (\Exception $e) {
            Log::error('Image download failed', ['url' => $url, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Send completion notification to user (updated to map stats for compatibility)
     */
    private function sendCompletionNotification($history, bool $success, array $stats, array $errors = []): void
    {
        $user = User::find($history->user_id);
        if ($user) {
            $notificationData = [
                'history_id' => $history->id,
                'filename' => $history->filename,
                'region_id' => $history->region_id,
                'created' => 0, // No new products; set to 0 for image import
                'updated' => $stats['updated'] ?? 0, // Images added/updated
                'skipped' => $stats['skipped_locked'] ?? 0, // Locked SKUs skipped
                'success' => $success,
                'errors' => $errors,
                'type' => 'image_csv', // For distinction in notification
            ];
            Notification::send($user, new ImportCompleted($notificationData));
            Log::info('Image import completion notification sent', [
                'user_id' => $user->id,
                'history_id' => $history->id,
                'success' => $success
            ]);
        }
    }

    /**
     * Send email alert to region contacts (updated to map stats for compatibility)
     */
    private function sendRegionEmail($history, bool $success, array $stats, array $errors = []): void
    {
        $region = Region::find($history->region_id);
        if (!$region || !$region->status) {
            Log::info('Region inactive or not found; skipping email alert', ['region_id' => $history->region_id]);
            return;
        }
        $emailTo = $region->email_to;
        $ccEmails = array_filter(array_map('trim', explode(',', $region->cc ?? '')));
        if (empty($emailTo) && empty($ccEmails)) {
            Log::info('No email recipients configured for region; skipping alert', ['region_id' => $history->region_id]);
            return;
        }
        $emailData = [
            'history_id' => $history->id,
            'filename' => $history->filename,
            'region_id' => $history->region_id,
            'region_name' => $region->name,
            'created' => 0, // No new products; set to 0 for image import
            'updated' => $stats['updated'] ?? 0, // Images added/updated
            'skipped' => $stats['skipped_locked'] ?? 0, // Locked SKUs skipped
            'success' => $success,
            'errors' => $errors,
            'type' => 'image_csv', // For distinction in mailable
            'history_url' => route('admin.import-export.image-history.show', $history->id),
        ];
        try {
            Mail::to($emailTo)
                ->cc($ccEmails)
                ->queue(new ImportCompletionAlert($emailData));
            Log::info('Region image import alert email queued', [
                'region_id' => $history->region_id,
                'to' => $emailTo,
                'cc_count' => count($ccEmails),
                'success' => $success
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue region image import alert email: ' . $e->getMessage(), [
                'region_id' => $history->region_id,
                'history_id' => $history->id
            ]);
        }
    }
}
