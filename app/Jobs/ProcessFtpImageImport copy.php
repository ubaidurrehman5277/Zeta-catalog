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
use App\Models\ImportHistory;
use App\Models\User;
use App\Models\Region;
use App\Models\Product;
use App\Models\ProductImage; // Assuming this model for images
use App\Notifications\ImportCompleted; // Reuse or create ImageImportCompleted
use App\Mail\ImportCompletionAlert; // Reuse or create ImageImportCompletionAlert
use League\Flysystem\Filesystem;
use League\Flysystem\Ftp\FtpAdapter;
use League\Flysystem\AdapterInterface;

class ProcessFtpImageImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 3;

    private $ftpHost;
    private $ftpUsername;
    private $ftpPassword;
    private $ftpPath;
    private $regionId;
    private $fileName;
    private $historyId;
    private $measurementSystem;

    public function __construct(
        string $ftpHost,
        string $ftpUsername,
        string $ftpPassword,
        string $ftpPath,
        int $regionId,
        string $fileName,
        int $historyId,
        string $measurementSystem = 'kg_cm'
    ) {
        $this->ftpHost = $ftpHost;
        $this->ftpUsername = $ftpUsername;
        $this->ftpPassword = $ftpPassword;
        $this->ftpPath = $ftpPath;
        $this->regionId = $regionId;
        $this->fileName = $fileName;
        $this->historyId = $historyId;
        $this->measurementSystem = $measurementSystem;
    }

    public function handle()
    {
        $history = ImportHistory::findOrFail($this->historyId);
        $history->update(['status' => 3]); // In Progress
        Log::info('FTP image import job started', ['history_id' => $this->historyId]);

        try {
            $stats = [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => []
            ];

            // Setup FTP adapter (using Flysystem)
            $adapter = new FtpAdapter(
                $this->ftpHost,
                $this->ftpUsername,
                $this->ftpPassword,
                $this->ftpPath
            );
            $filesystem = new Filesystem($adapter);

            // List FTP files (assume images are .jpg/.png with SKU prefix, e.g., "SKU123_main.jpg")
            $files = $filesystem->listContents('/', true); // Recursive
            $imageFiles = array_filter($files, function ($file) {
                return in_array(strtolower(pathinfo($file['basename'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif']);
            });

            $chunkSize = 100; // Smaller for images to avoid memory issues
            $chunk = [];
            foreach ($imageFiles as $file) {
                $sku = $this->extractSkuFromFilename($file['basename']); // Custom method, e.g., parse "SKU123_main.jpg" -> "SKU123"
                if (empty($sku)) {
                    $stats['skipped']++;
                    continue;
                }

                // Download to temp storage
                $tempPath = 'temp/ftp/' . $file['path'];
                $filesystem->readStream($file['path']);
                $stream = $filesystem->readStream($file['path']);
                Storage::disk('local')->put($tempPath, $stream);
                fclose($stream);

                $chunk[] = [
                    'sku' => $sku,
                    'local_path' => $tempPath,
                    'original_name' => $file['basename'],
                    'mime_type' => $file['type'] ?? 'image/jpeg',
                ];

                if (count($chunk) >= $chunkSize) {
                    $this->processImageChunk($chunk, $stats);
                    $chunk = [];
                    gc_collect_cycles(); // Memory cleanup
                }
            }

            // Process remaining
            if (!empty($chunk)) {
                $this->processImageChunk($chunk, $stats);
            }

            // Clean up temp files
            Storage::disk('local')->deleteDirectory('temp/ftp');

            $this->handleCompletion($history, $stats, []);

        } catch (\Exception $e) {
            Storage::disk('local')->deleteDirectory('temp/ftp'); // Cleanup
            $this->handleCompletion($history, $stats ?? [], [$e->getMessage()]);
            Log::error('FTP image import failed: ' . $e->getMessage(), [
                'history_id' => $this->historyId,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    private function extractSkuFromFilename(string $filename): ?string
    {
        // Example: Parse "ABC123_main.jpg" -> "ABC123"
        if (preg_match('/^([A-Z0-9]+)_.+\.(jpg|jpeg|png|gif)$/i', $filename, $matches)) {
            return $matches[1];
        }
        return null;
    }

    private function processImageChunk(array $chunk, array &$stats): void
    {
        DB::beginTransaction();
        try {
            $skus = array_column($chunk, 'sku');
            $products = Product::whereIn('sku', $skus)->pluck('id', 'sku');

            foreach ($chunk as $item) {
                $productId = $products[$item['sku']] ?? null;
                if (!$productId) {
                    $stats['skipped']++;
                    continue;
                }

                $imagePath = $item['local_path'];
                // Resize/Process (example with Intervention Image - install if needed)
                // $image = Image::make(Storage::disk('local')->path($imagePath))->resize(800, 600)->encode();
                // $processedPath = 'images/' . uniqid() . '.' . pathinfo($imagePath, PATHINFO_EXTENSION);
                // Storage::disk('public')->put($processedPath, $image);

                // For simplicity, assume direct store
                $processedPath = 'images/' . $item['original_name'];
                Storage::disk('public')->put($processedPath, Storage::disk('local')->get($imagePath));

                // Create/Update image record
                $image = ProductImage::updateOrCreate(
                    ['product_id' => $productId, 'image_type' => 'main'], // Assume 'main' type
                    [
                        'path' => $processedPath,
                        'region_id' => $this->regionId,
                        'is_primary' => true,
                        'updated_at' => now(),
                    ]
                );

                if ($image->wasRecentlyCreated) {
                    $stats['created']++;
                } else {
                    $stats['updated']++;
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = $e->getMessage();
            throw $e;
        }
    }

    private function handleCompletion($history, array $stats, array $errors): void
    {
        $success = empty($errors);
        $successStats = [
            'created' => $stats['created'],
            'updated' => $stats['updated'],
            'skipped' => $stats['skipped']
        ];

        if ($success) {
            $history->update([
                'status' => 1, // Success
                'success_log' => $successStats
            ]);
            $this->sendCompletionNotification($history, true, $successStats);
            $this->sendRegionEmail($history, true, $successStats);
            Log::info('FTP image import completed', ['history_id' => $this->historyId, 'stats' => $successStats]);
        } else {
            $history->update([
                'status' => 2, // Error
                'error_log' => $errors,
                'success_log' => $successStats
            ]);
            $this->sendCompletionNotification($history, false, $successStats, $errors);
            $this->sendRegionEmail($history, false, $successStats, $errors);
            Log::error('FTP image import completed with errors', ['history_id' => $this->historyId, 'errors' => $errors]);
        }
    }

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
                'type' => 'ftp_images', // To distinguish in notification
            ];
            Notification::send($user, new ImportCompleted($notificationData)); // Or new ImageImportCompleted
            Log::info('Image import notification sent', ['user_id' => $user->id, 'history_id' => $history->id]);
        }
    }

    private function sendRegionEmail($history, bool $success, array $stats, array $errors = []): void
    {
        $region = Region::find($history->region_id);
        if (!$region || !$region->status) {
            Log::info('Skipping email: inactive region', ['region_id' => $history->region_id]);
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
            'type' => 'ftp_images', // For custom email template
        ];

        try {
            Mail::to($emailTo)
                ->cc($ccEmails)
                ->queue(new ImportCompletionAlert($emailData)); // Or new ImageImportCompletionAlert
            Log::info('Image import email queued', ['region_id' => $history->region_id, 'success' => $success]);
        } catch (\Exception $e) {
            Log::error('Email queue failed: ' . $e->getMessage(), ['history_id' => $history->id]);
        }
    }
}
