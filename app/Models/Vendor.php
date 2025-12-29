<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = ['name', 'status'];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function currentPriceStock()
    {
        return $this->hasMany(CurrentPriceStock::class);
    }

    public function priceStockHistory()
    {
        return $this->hasMany(PriceStockHistory::class);
    }
}
