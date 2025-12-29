<?php

namespace App\Http\Controllers\Admin\ProductImages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\Region;
use App\Models\MediaGallery;
use App\Models\ProductMedia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProductImageController extends Controller
{
    public function manageIndex()
    {
        $regions = Region::where('status', 1)->get();
        return view('admin.product-images.manage', compact('regions'));
    }

    // AJAX: Fetch SKUs by region
    public function getSkusByRegion($regionId)
    {
        try {
            $skus = DB::table('products as p')
                ->join('product_region_data as prd', 'p.id', '=', 'prd.product_id')
                ->where('prd.region_id', $regionId)
                ->select('p.id', 'p.sku')
                ->get()
                ->map(function ($item) {
                    return ['id' => $item->id, 'sku' => $item->sku];
                });

            return response()->json($skus);
        } catch (\Exception $e) {
            Log::error('Failed to fetch SKUs for region', ['region_id' => $regionId, 'error' => $e->getMessage()]);
            return response()->json(['error' => 'Server error loading SKUs'], 500);
        }
    }

    // AJAX: Fetch existing images for SKU/region
    public function getExistingImages($sku, $regionId)
    {
        try {
            $product = Product::where('sku', $sku)->first();
            if (!$product) {
                return response()->json(['error' => 'Product not found for SKU: ' . $sku], 404);
            }

            $images = ProductMedia::where('product_id', $product->id)
                ->where('region_id', $regionId)
                ->with('mediaGallery')
                ->get()
                ->map(function ($media) {
                    $gallery = $media->mediaGallery;
                    return [
                        'id' => $media->id,
                        'path' => $gallery->file_path,
                        'filename' => basename($gallery->file_path),
                        'filesize' => $gallery->filesize,
                        'width' => $gallery->width,
                        'height' => $gallery->height,
                        'is_canonical' => $media->is_canonical,
                    ];
                });

            return response()->json($images);
        } catch (\Exception $e) {
            Log::error('Failed to fetch existing images', ['sku' => $sku, 'region_id' => $regionId, 'error' => $e->getMessage()]);
            return response()->json(['error' => 'Server error loading images'], 500);
        }
    }

    public function storeFromSku(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'region_id' => 'required|exists:regions,id',
            'sku' => 'required|string|max:100',
            'images.*' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:5120',
            'removed_ids' => 'sometimes|json',
            'primary_id' => 'sometimes|nullable|integer',
            'primary_new_index' => 'sometimes|nullable|integer|min:-1',
        ]);

        if ($validator->fails()) {
            Log::error('Validation failed for image update', ['errors' => $validator->errors(), 'data' => $request->all()]);
            return back()->withErrors($validator)->withInput();
        }

        $product = Product::where('sku', $request->sku)->first();
        if (!$product) {
            return back()->withInput()->with('error', 'Product with SKU "' . $request->sku . '" not found.');
        }

        $region = Region::findOrFail($request->region_id);

        if ($product->isLockedForRegion($request->region_id)) {
            return back()->withInput()->with('error', 'Product is locked for this region. Cannot modify images.');
        }

        // Manually decode and validate removed_ids
        $removedIds = json_decode($request->removed_ids ?? '[]', true) ?? [];
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($removedIds)) {
            return back()->withInput()->withErrors(['removed_ids' => 'Invalid format for removed IDs.']);
        }

        // Optional: Validate each ID is numeric and positive (existence checked in query later)
        foreach ($removedIds as $id) {
            if (!is_numeric($id) || $id <= 0) {
                return back()->withInput()->withErrors(['removed_ids' => 'One or more removed IDs are invalid.']);
            }
        }

        // Check current primary
        $currentPrimaryId = ProductMedia::where('product_id', $product->id)
            ->where('region_id', $request->region_id)
            ->where('is_canonical', 1)
            ->value('id');

        $primaryId = $request->input('primary_id');
        $primaryNewIndex = (int) $request->input('primary_new_index', -1);
        $hasNewImages = $request->hasFile('images') && count($request->file('images')) > 0;

        $willSetPrimary = false;
        if ($primaryId && $primaryId != $currentPrimaryId) {
            $willSetPrimary = true;
        } elseif ($hasNewImages && $primaryNewIndex >= 0) {
            $willSetPrimary = true;
        }

        $hasChanges = $hasNewImages || !empty($removedIds) || $willSetPrimary;

        if (!$hasChanges) {
            return back()->withInput()->with('info', 'No changes detected. Select a different primary or add/remove images to save.');
        }

        DB::beginTransaction();
        try {
            $uploadedImages = [];

            // Delete removed images
            if (!empty($removedIds)) {
                $removedMedias = ProductMedia::whereIn('id', $removedIds)
                    ->where('product_id', $product->id)
                    ->where('region_id', $request->region_id)
                    ->with('mediaGallery')
                    ->get();

                foreach ($removedMedias as $media) {
                    Storage::disk('public')->delete($media->mediaGallery->file_path);
                    $media->mediaGallery->delete();
                    $media->delete();
                }

                Log::info('Removed images', ['count' => $removedMedias->count(), 'ids' => $removedIds]);
            }

            // Add new images (always with is_canonical = false initially)
            if ($hasNewImages) {
                $dateFolder = Carbon::now()->format('Y-m-d');
                $regionSlug = strtolower(str_replace(' ', '_', $region->name));
                $folderBase = "uploads/products/{$regionSlug}/{$dateFolder}/" . $product->sku;

                foreach ($request->file('images') as $imageFile) {
                    $extension = $imageFile->getClientOriginalExtension();
                    $uniqueName = uniqid() . '.' . $extension;
                    $filePath = $folderBase . '/' . $uniqueName;
                    $imageFile->storeAs('public/' . $folderBase, $uniqueName);

                    $size = $imageFile->getSize();
                    $hash = md5_file($imageFile->path());
                    $imageInfo = getimagesize($imageFile->path());
                    $width = $imageInfo[0] ?? null;
                    $height = $imageInfo[1] ?? null;

                    $media = MediaGallery::create([
                        'file_path' => $filePath,
                        'file_hash' => $hash,
                        'width' => $width,
                        'height' => $height,
                        'filesize' => $size,
                    ]);

                    $productMedia = ProductMedia::create([
                        'product_id' => $product->id,
                        'region_id' => $request->region_id,
                        'media_gallery_id' => $media->id,
                        'is_canonical' => false,
                        'media_status' => 'fetched',
                    ]);

                    $uploadedImages[] = [
                        'id' => $productMedia->id,
                        'path' => $filePath,
                        'filesize' => $size,
                        'width' => $width,
                        'height' => $height,
                        'filename' => $uniqueName,
                    ];
                }
            }

            // Handle user-selected primary image
            $hasUserPrimary = false;
            if ($primaryId && $primaryId != $currentPrimaryId) {
                $primaryMedia = ProductMedia::where('id', $primaryId)
                    ->where('product_id', $product->id)
                    ->where('region_id', $request->region_id)
                    ->first();
                if ($primaryMedia) {
                    ProductMedia::where('product_id', $product->id)
                        ->where('region_id', $request->region_id)
                        ->update(['is_canonical' => false]);
                    $primaryMedia->update(['is_canonical' => true]);
                    $hasUserPrimary = true;
                    Log::info('Set existing primary image', ['primary_id' => $primaryId, 'sku' => $request->sku]);
                }
            } elseif ($hasNewImages && $primaryNewIndex >= 0 && $primaryNewIndex < count($uploadedImages)) {
                $newPrimaryId = $uploadedImages[$primaryNewIndex]['id'];
                ProductMedia::where('product_id', $product->id)
                    ->where('region_id', $request->region_id)
                    ->update(['is_canonical' => false]);
                ProductMedia::find($newPrimaryId)->update(['is_canonical' => true]);
                $hasUserPrimary = true;
                Log::info('Set new primary image', ['primary_id' => $newPrimaryId, 'sku' => $request->sku]);
            }

            DB::commit();

            // Auto-set first image as primary if no user selection and images exist
            if (!$hasUserPrimary) {
                $allMedias = ProductMedia::where('product_id', $product->id)
                    ->where('region_id', $request->region_id)
                    ->get();
                if ($allMedias->count() > 0) {
                    $currentPrimary = $allMedias->firstWhere('is_canonical', true);
                    if (!$currentPrimary) {
                        $allMedias->first()->update(['is_canonical' => true]);
                        Log::info('Auto-set first primary image', ['sku' => $request->sku]);
                    }
                }
            }

            // Fetch all current images after update for display
            $currentImages = ProductMedia::where('product_id', $product->id)
                ->where('region_id', $request->region_id)
                ->with('mediaGallery')
                ->get()
                ->map(function ($media) {
                    $gallery = $media->mediaGallery;
                    return [
                        'id' => $media->id,
                        'path' => $gallery->file_path,
                        'filename' => basename($gallery->file_path),
                        'filesize' => $gallery->filesize,
                        'width' => $gallery->width,
                        'height' => $gallery->height,
                        'is_canonical' => $media->is_canonical,
                    ];
                });

            $message = 'Changes saved successfully for SKU: ' . $request->sku . ' (Region: ' . $region->name . ').';
            if (!empty($removedIds)) {
                $message .= ' Removed ' . count($removedIds) . ' existing image(s).';
            }
            if ($hasNewImages) {
                $message .= ' Added ' . count($request->file('images')) . ' new image(s).';
            }
            if ($hasUserPrimary) {
                $message .= ' Set primary image.';
            }

            Log::info('Images updated via manual SKU', [
                'sku' => $request->sku,
                'region_id' => $request->region_id,
                'removed_count' => count($removedIds),
                'added_count' => $hasNewImages ? count($request->file('images')) : 0,
                'primary_set' => $hasUserPrimary ? ($primaryId ?? $primaryNewIndex) : false,
            ]);

            return back()->with('success', $message)
                        ->with('updated_images', $currentImages)
                        ->withInput(['region_id' => $request->region_id, 'sku' => $request->sku]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Image update failed', ['sku' => $request->sku, 'error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return back()->withInput()->with('error', 'Failed to update images: ' . $e->getMessage());
        }
    }

    public function store(Request $request, $productId, $regionId)
    {
        $product = Product::findOrFail($productId);
        $region = Region::findOrFail($regionId);

        // Check lock
        if ($product->isLockedForRegion($regionId)) {
            return back()->with('error', 'Product is locked for this region. Cannot add images.');
        }

        $request->validate([
            'images.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120', // 5MB
        ]);

        $dateFolder = Carbon::now()->format('Y-m-d');
        $folderBase = "uploads/products/{$region->name}/{$dateFolder}/{$product->sku}";

        $newMedias = [];
        foreach ($request->file('images') as $image) {
            $uniqueName = uniqid() . '.' . $image->getClientOriginalExtension();
            $filePath = $folderBase . '/' . $uniqueName;
            $image->storeAs('public/' . $folderBase, $uniqueName);

            $fullPath = $image->path();
            $size = $image->getSize();
            $hash = md5_file($fullPath);
            $imageInfo = getimagesize($fullPath);
            $width = $imageInfo[0] ?? null;
            $height = $imageInfo[1] ?? null;

            $media = MediaGallery::create([
                'file_path' => $filePath,
                'file_hash' => $hash,
                'width' => $width,
                'height' => $height,
                'filesize' => $size,
            ]);

            $productMedia = ProductMedia::create([
                'product_id' => $product->id,
                'region_id' => $regionId,
                'media_gallery_id' => $media->id,
                'is_canonical' => false,
                'media_status' => 'fetched',
            ]);

            $newMedias[] = $productMedia;
        }

        // Auto-set first new as primary if no existing primary
        $existingPrimary = ProductMedia::where('product_id', $product->id)
            ->where('region_id', $regionId)
            ->where('is_canonical', true)
            ->exists();
        if (!$existingPrimary && count($newMedias) > 0) {
            $newMedias[0]->update(['is_canonical' => true]);
        }

        Log::info('Images uploaded', ['product_id' => $productId, 'region_id' => $regionId, 'count' => count($request->file('images'))]);

        return back()->with('success', 'Images uploaded successfully.');
    }

    public function destroy($productId, $regionId, $mediaId)
    {
        $media = ProductMedia::where('product_id', $productId)
            ->where('region_id', $regionId)
            ->where('id', $mediaId)
            ->with('mediaGallery')
            ->firstOrFail();

        if ($media->isLocked()) {
            return back()->with('error', 'Image cannot be deleted due to lock.');
        }

        // If deleting the primary, auto-set another as primary if exists
        $isPrimary = $media->is_canonical;

        // Delete file first
        Storage::disk('public')->delete($media->mediaGallery->file_path);

        // Delete DB
        $media->mediaGallery->delete();
        $media->delete();

        if ($isPrimary) {
            $remainingMedias = ProductMedia::where('product_id', $productId)
                ->where('region_id', $regionId)
                ->get();
            if ($remainingMedias->count() > 0) {
                $remainingMedias->first()->update(['is_canonical' => true]);
            }
        }

        return back()->with('success', 'Image deleted successfully.');
    }
}
