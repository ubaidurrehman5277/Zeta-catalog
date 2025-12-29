<?php
namespace App\Traits;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use App\Models\MediaGallery;
use App\Models\ProductMedia;
use App\Models\ProductRegionData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait HandlesMediaUploads
{
    protected function storeImage($fileOrContent, $sku, $regionCode = 'global', $isCanonical = false, $sourceUrl = null, $isLocked = false)
    {
        $date = now()->format('Y/m');
        $path = "media/{$regionCode}/{$date}/{$sku}/";
        $extension = $fileOrContent instanceof \Illuminate\Http\UploadedFile ? $fileOrContent->getClientOriginalExtension() : pathinfo($sourceUrl, PATHINFO_EXTENSION) ?: 'jpg';
        $filename = Str::uuid() . '.' . $extension;
        $fullPath = $path . $filename;

        // Handle file or content
        if ($fileOrContent instanceof \Illuminate\Http\UploadedFile) {
            $image = Image::make($fileOrContent->path())->resize(1920, null, function ($constraint) {
                $constraint->aspectRatio(); $constraint->upsize();
            })->encode();
            $hashSource = $fileOrContent->path();
        } else {  // Content from URL/FTP
            $image = Image::make($fileOrContent)->resize(1920, null, function ($constraint) {
                $constraint->aspectRatio(); $constraint->upsize();
            })->encode();
            $hashSource = $fileOrContent;
        }
        Storage::disk('public')->put($fullPath, $image);

        $dimensions = getimagesize($hashSource);  // Adjust for content if needed
        $hash = md5_file($hashSource) ?? md5($fileOrContent);

        // Dedupe: Check existing hash
        $existingMedia = MediaGallery::where('file_hash', $hash)->first();
        if ($existingMedia) {
            return ['media_gallery_id' => $existingMedia->id, 'file_path' => $existingMedia->file_path];  // Reuse
        }

        $media = MediaGallery::create([
            'file_path' => $fullPath,
            'file_hash' => $hash,
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
            'filesize' => $fileOrContent instanceof \Illuminate\Http\UploadedFile ? $fileOrContent->getSize() : strlen($fileOrContent),
        ]);

        return ['media_gallery_id' => $media->id, 'file_path' => $fullPath];
    }

    protected function linkMediaToProduct($productId, $mediaGalleryId, $isCanonical = false, $sourceUrl = null, $mediaStatus = 'fetched', $isLocked = false, $regionId = null)
    {
        // Lock check: Skip if product-region locked
        if ($regionId) {
            $isProductLocked = ProductRegionData::where('product_id', $productId)->where('region_id', $regionId)->where('is_locked', 1)->exists();
            if ($isProductLocked) {
                Log::warning("Image link skipped: Product {$productId} locked for region {$regionId}");
                return false;
            }
        }

        ProductMedia::updateOrCreate(
            ['product_id' => $productId, 'media_gallery_id' => $mediaGalleryId],
            ['is_canonical' => $isCanonical, 'source_url' => $sourceUrl, 'media_status' => $mediaStatus, 'is_locked' => $isLocked]
        );
        if ($isCanonical) {
            // Unset others
            ProductMedia::where('product_id', $productId)->where('id', '!=', DB::table('product_media')->where('media_gallery_id', $mediaGalleryId)->value('id'))->update(['is_canonical' => false]);
        }
        return true;
    }

    protected function downloadFromUrl($url, $sku, $regionCode, $isCanonical)
    {
        try {
            $response = file_get_contents($url);
            if ($response === false) return null;
            $tempPath = storage_path('app/temp/' . Str::uuid() . '.tmp');
            file_put_contents($tempPath, $response);
            $file = new \Illuminate\Http\UploadedFile($tempPath, basename($url), mime_content_type($tempPath), null, true);
            $result = $this->storeImage($file, $sku, $regionCode, $isCanonical, $url);
            unlink($tempPath);
            return $result;
        } catch (\Exception $e) {
            Log::error("Image download failed for URL {$url}: " . $e->getMessage());
            return null;
        }
    }
}
