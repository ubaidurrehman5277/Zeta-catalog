<?php

namespace App\Services\Import;

use App\Models\MediaGallery;
use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles image processing and storage
 */
class ImageProcessorService
{
    protected $regionId;
    protected $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    protected $maxImageSize = 10 * 1024 * 1024; // 10MB

    public function setContext(int $regionId): void
    {
        $this->regionId = $regionId;
    }

    /**
     * Process images from CSV data
     */
    public function processFromCsv(array $chunk, array &$stats): void
    {
        DB::beginTransaction();
        try {
            $skus = array_column($chunk, 'sku');
            $products = Product::whereIn('sku', $skus)
                ->with([
                    'regionData' => function ($q) {
                        $q->where('region_id', $this->regionId);
                    }
                ])
                ->get()
                ->keyBy('sku');

            foreach ($chunk as $item) {
                $sku = $item['sku'];
                $imageUrls = $item['image_urls'];

                $product = $products[$sku] ?? null;

                if (!$product) {
                    $stats['errors'][] = "Product not found: {$sku}";
                    $stats['skipped']++;
                    continue;
                }

                // Check if product is locked for this region
                $regionData = $product->regionData->first();
                if ($regionData && $regionData->is_locked) {
                    $stats['errors'][] = "Product locked: {$sku}";
                    $stats['skipped']++;
                    continue;
                }

                // Process each image URL
                $processedCount = 0;
                foreach ($imageUrls as $index => $url) {
                    try {
                        $result = $this->downloadAndStoreImage($url, $product->id, $sku, $index);
                        if ($result) {
                            $processedCount++;
                        }
                    } catch (\Exception $e) {
                        $stats['errors'][] = "Image download failed for {$sku}: " . $e->getMessage();
                    }
                }

                if ($processedCount > 0) {
                    $stats['updated']++;
                    $stats['images_processed'] += $processedCount;
                } else {
                    $stats['skipped']++;
                }
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = "Chunk processing failed: " . substr($e->getMessage(), 0, 200);
            Log::error('Image CSV chunk processing failed', [
                'error' => $e->getMessage(),
                'skus' => array_slice($skus, 0, 5)
            ]);
        }
    }

    /**
     * Process images from FTP directory
     */
    public function processFromFtp(array $ftpFiles, array &$stats): void
    {
        DB::beginTransaction();
        try {
            // Group files by SKU
            $filesBySku = [];
            foreach ($ftpFiles as $file) {
                $sku = $this->extractSkuFromFilename($file['basename']);
                if ($sku) {
                    $filesBySku[$sku][] = $file;
                }
            }

            $skus = array_keys($filesBySku);
            $products = Product::whereIn('sku', $skus)
                ->with([
                    'regionData' => function ($q) {
                        $q->where('region_id', $this->regionId);
                    }
                ])
                ->get()
                ->keyBy('sku');

            foreach ($filesBySku as $sku => $files) {
                $product = $products[$sku] ?? null;

                if (!$product) {
                    $stats['skipped']++;
                    continue;
                }

                // Check if product is locked
                $regionData = $product->regionData->first();
                if ($regionData && $regionData->is_locked) {
                    $stats['skipped']++;
                    continue;
                }

                // Process each file
                $processedCount = 0;
                foreach ($files as $index => $file) {
                    try {
                        $result = $this->storeLocalImage(
                            $file['local_path'],
                            $product->id,
                            $sku,
                            $index,
                            $file['basename']
                        );
                        if ($result) {
                            $processedCount++;
                        }
                    } catch (\Exception $e) {
                        $stats['errors'][] = "File processing failed for {$sku}: " . $e->getMessage();
                    }
                }

                if ($processedCount > 0) {
                    $stats['updated']++;
                    $stats['images_processed'] += $processedCount;
                } else {
                    $stats['skipped']++;
                }
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $stats['errors'][] = "FTP processing failed: " . substr($e->getMessage(), 0, 200);
            Log::error('FTP image processing failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Download image from URL and store it
     */
    private function downloadAndStoreImage(string $url, int $productId, string $sku, int $index): bool
    {
        // Validate URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \Exception("Invalid URL: {$url}");
        }

        // Download image
        $imageContent = @file_get_contents($url, false, stream_context_create([
            'http' => [
                'timeout' => 30,
                'user_agent' => 'Mozilla/5.0'
            ]
        ]));

        if ($imageContent === false) {
            throw new \Exception("Failed to download image from: {$url}");
        }

        // Check file size
        if (strlen($imageContent) > $this->maxImageSize) {
            throw new \Exception("Image too large: " . strlen($imageContent) . " bytes");
        }

        // Get extension from URL or content
        $extension = $this->getExtensionFromUrl($url) ?? $this->getExtensionFromContent($imageContent);

        if (!in_array(strtolower($extension), $this->allowedExtensions)) {
            throw new \Exception("Invalid image format: {$extension}");
        }

        // Generate filename
        $filename = $this->generateImageFilename($sku, $index, $extension);
        $storagePath = "product_images/{$sku}/{$filename}";

        // Store image
        Storage::disk('public')->put($storagePath, $imageContent);

        // Save to database
        $this->saveImageRecord($productId, $storagePath, $index === 0);

        return true;
    }

    /**
     * Store local image file (for FTP imports)
     */
    private function storeLocalImage(string $localPath, int $productId, string $sku, int $index, string $originalName): bool
    {
        $fullPath = Storage::disk('local')->path($localPath);

        if (!file_exists($fullPath)) {
            throw new \Exception("Local file not found: {$localPath}");
        }

        // Check file size
        $fileSize = filesize($fullPath);
        if ($fileSize > $this->maxImageSize) {
            throw new \Exception("Image too large: {$fileSize} bytes");
        }

        // Get extension
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, $this->allowedExtensions)) {
            throw new \Exception("Invalid image format: {$extension}");
        }

        // Generate filename
        $filename = $this->generateImageFilename($sku, $index, $extension);
        $storagePath = "product_images/{$sku}/{$filename}";

        // Copy to public storage
        Storage::disk('public')->put($storagePath, file_get_contents($fullPath));

        // Save to database
        $this->saveImageRecord($productId, $storagePath, $index === 0);

        return true;
    }

    /**
     * Save image record to database
     */
    private function saveImageRecord(int $productId, string $storagePath, bool $isPrimary = false): void
    {
        // First: insert or get the media_gallery entry
        $mediaGallery = MediaGallery::updateOrCreate(
            ['file_path' => $storagePath],
            [
                'file_hash' => $this->generateFileHash(Storage::disk('public')->path($storagePath)),
                'filesize' => Storage::disk('public')->size($storagePath),
                // Optional: add width/height detection using getimagesize()
            ]
        );

        // Then: link it to the product in product_media
        ProductMedia::updateOrCreate(
            [
                'product_id' => $productId,
                'media_gallery_id' => $mediaGallery->id,
                'region_id' => $this->regionId,
            ],
            [
                'is_canonical' => $isPrimary,
                'source_url' => null, // or keep original URL if needed
                'media_status' => 'fetched',
            ]
        );
    }

    private function generateFileHash(string $fullPath): string
    {
        return hash('sha256', file_get_contents($fullPath));
    }

    /**
     * Extract SKU from filename (e.g., "ABC123_main.jpg" -> "ABC123")
     */
    private function extractSkuFromFilename(string $filename): ?string
    {
        // Remove extension
        $name = pathinfo($filename, PATHINFO_FILENAME);

        // Try to extract SKU (alphanumeric before underscore or dash)
        if (preg_match('/^([A-Z0-9\-]+)[\-_]?/i', $name, $matches)) {
            return strtoupper($matches[1]);
        }

        // If no separator, use whole filename as SKU
        return strtoupper($name);
    }

    /**
     * Generate standardized image filename
     */
    private function generateImageFilename(string $sku, int $index, string $extension): string
    {
        $timestamp = time();
        $suffix = $index === 0 ? 'main' : $index;
        return "{$sku}_{$suffix}_{$timestamp}.{$extension}";
    }

    /**
     * Get extension from URL
     */
    private function getExtensionFromUrl(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        return $extension ?: null;
    }

    /**
     * Get extension from image content (using mime type)
     */
    private function getExtensionFromContent(string $content): ?string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_buffer($finfo, $content);
        finfo_close($finfo);

        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        return $mimeToExt[$mimeType] ?? null;
    }

    /**
     * Parse multiple image URLs from a string (comma-separated)
     */
    public function parseImageUrls(string $urlString): array
    {
        // Split by comma and clean
        $urls = array_map('trim', explode(',', $urlString));

        // Remove empty values
        $urls = array_filter($urls);

        return array_values($urls);
    }
}
