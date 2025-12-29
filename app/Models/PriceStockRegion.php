<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// PriceStockRegion Model
class PriceStockRegion extends Model
{
    public $table = 'price_stock_regions';
    protected $fillable = ['code', 'name', 'status', 'email_to', 'cc', 'ftp_source_id'];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function ftpSource()
    {
        return $this->belongsTo(FtpSource::class, 'ftp_source_id');
    }

    public function currentPriceStock()
    {
        return $this->hasMany(CurrentPriceStock::class);
    }

    public function priceStockRegion(): BelongsTo
    {
        return $this->belongsTo(PriceStockRegion::class, 'price_stock_region_id');
    }

    public function priceStockHistory()
    {
        return $this->hasMany(PriceStockHistory::class);
    }
}
