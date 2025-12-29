<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductLockHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'locker_id',
        'on_behalf_of_id',
        'on_behalf_email',
        'locked_at',
        'subject',
        'message',
        'locked_products',
        'locked_attributes',
        'lock_type',
        'region_id',
        'action', // Added
    ];

    protected $casts = [
        'locked_products' => 'array',
        'locked_attributes' => 'array',
        'locked_at' => 'datetime',
    ];

    public function locker()
    {
        return $this->belongsTo(User::class, 'locker_id');
    }

    public function onBehalfUser()
    {
        return $this->belongsTo(User::class, 'on_behalf_of_id');
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }
}
