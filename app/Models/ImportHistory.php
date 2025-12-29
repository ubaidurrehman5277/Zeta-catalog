<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImportHistory extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'region_id',
        'price_stock_region_id',  // ← NEW: Add this
        'filename',
        'status',
        'success_log',
        'error_log',
        'archived_path', // NEW
        'source_measurement_system', // NEW
        'type'
    ];


    protected $casts = [
        'success_log' => 'array',
        'error_log' => 'array',
        'status' => 'integer',
        'type' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            0 => 'Pending',
            1 => 'Completed',
            2 => 'Error',
            3 => 'In Progress'
        ];

        return $labels[$this->status] ?? 'Unknown';
    }

    public function getStatusClassAttribute()
    {
        $classes = [
            0 => 'text-yellow-600 bg-yellow-100',
            1 => 'text-emerald-600 bg-emerald-100',
            2 => 'text-red-600 bg-red-100',
            3 => 'text-blue-600 bg-blue-100'
        ];

        return $classes[$this->status] ?? 'text-gray-600 bg-gray-100';
    }
}
