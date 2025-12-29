<?php
// Model: php artisan make:model ConversionHistory

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class ConversionHistory extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'user_id',
        'input_filename',
        'output_filename',
        'status',
        'error_message',
        'total_rows',
        'valid_rows',
    ];

    protected $casts = [
        'error_message' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scope for user's recent conversions
    public function scopeRecent($query, $limit = 10)
    {
        return $query->where('user_id', auth()->id())->orderBy('created_at', 'desc')->limit($limit);
    }
}
