<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attribute extends BaseModel
{
    use HasFactory;
    protected $fillable = [
        'code',
        'backend_type',
        'frontend_label',
        'is_translatable',
        'is_region_specific',
        'is_used_in_grid',
        'is_used_in_product_listing',
        'is_required',
        'sort_order',
        'is_enabled', // ✅ Added
    ];
}
