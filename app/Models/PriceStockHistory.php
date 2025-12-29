<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// PriceStockHistory Model
class PriceStockHistory extends Model
{
    protected $table = 'price_stock_history';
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
        'recorded_date',
        'created_at'
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'price' => 'decimal:2',
        'qty' => 'integer',
        'recorded_date' => 'date',
        'created_at' => 'datetime',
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
}
