<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Condition Model
class Condition extends Model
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
