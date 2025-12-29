<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FtpSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'region_id',
        'price_stock_region_id',
        'protocol',
        'host',
        'port',
        'username',
        'password',
        'product_file_url',
        'prices_file_url',
    ];

    protected $casts = [
        'port' => 'integer',
    ];

    /**
     * Relationship: Region for product imports
     */
    // public function region(): BelongsTo
    // {
    //     return $this->belongsTo(Region::class);
    // }

    // /**
    //  * Relationship: PriceStockRegion for prices & stock imports
    //  */
    // public function priceStockRegion(): BelongsTo
    // {
    //     return $this->belongsTo(PriceStockRegion::class);
    // }

    /**
     * Relationship: Data Region for product imports (table: data_regions)
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id', 'id');
    }

    /**
     * Relationship: PriceStockRegion for prices & stock imports
     */
    public function priceStockRegion(): BelongsTo
    {
        return $this->belongsTo(PriceStockRegion::class, 'price_stock_region_id', 'id');
    }

    /**
     * Relationship: Stores using this FTP source (if any)
     */
    public function stores()
    {
        return $this->hasMany(Store::class, 'ftp_source_id');
    }

    /**
     * Encrypt password when setting
     */
    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * Decrypt password when getting
     */
    public function getPasswordAttribute($value)
    {
        if (!$value) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            // Fallback for legacy unencrypted passwords
            return $value;
        }
    }

    /**
     * Check if product import is configured
     */
    public function hasProductImport(): bool
    {
        return !empty($this->region_id) && !empty($this->product_file_url);
    }

    /**
     * Check if price/stock import is configured
     */
    public function hasPriceStockImport(): bool
    {
        return !empty($this->price_stock_region_id) && !empty($this->prices_file_url);
    }

    /**
     * Check if both product and price/stock imports are configured
     */
    public function isFullyConfigured(): bool
    {
        return $this->hasProductImport() && $this->hasPriceStockImport();
    }

    /**
     * Check if at least one import type is configured
     */
    public function hasAnyImport(): bool
    {
        return $this->hasProductImport() || $this->hasPriceStockImport();
    }
}
