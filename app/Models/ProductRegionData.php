<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductRegionData extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'region_id', 'is_locked'];

    public function region()
    {
        return $this->belongsTo(Region::class);
    }
}
