<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'media_gallery_id', 'region_id', 'is_canonical', 'source_url', 'media_status'
    ];

    protected $casts = [
        'is_canonical' => 'boolean',
        'media_status' => 'string',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function mediaGallery()
    {
        return $this->belongsTo(MediaGallery::class);
    }

    // Scope for region-specific
    public function scopeForRegion($query, $regionId)
    {
        return $query->where('region_id', $regionId);
    }

    // Check if locked (reuse product lock logic)
    public function isLocked()
    {
        return $this->product->isLockedForRegion($this->region_id);
    }
}
