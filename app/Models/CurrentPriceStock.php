<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// CurrentPriceStock Model
class CurrentPriceStock extends Model
{
    protected $table = 'current_price_stock';
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'price_stock_region_id',
        'manufacturer_id',
        'vendor_id',
        'condition_id',
        'title',
        'qty',
        'cost',
        'price',
        'last_updated'
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'price' => 'decimal:2',
        'qty' => 'integer',
        'last_updated' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function priceStockRegion()
    {
        return $this->belongsTo(PriceStockRegion::class);
    }

    public function manufacturer()
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function condition()
    {
        return $this->belongsTo(Condition::class);
    }

    // Helper method to get margin percentage
    public function getMarginPercentageAttribute()
    {
        if (!$this->cost || $this->cost == 0) {
            return 0;
        }
        return (($this->price - $this->cost) / $this->price) * 100;
    }
}
