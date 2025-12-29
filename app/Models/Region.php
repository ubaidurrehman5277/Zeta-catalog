<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    use HasFactory;

    public $table = 'data_regions';
    protected $fillable = [
        'code',
        'name',
        'status',
        'email_to', // NEW
        'cc',       // NEW
        'measurement_system', // NEW
    ];
}
