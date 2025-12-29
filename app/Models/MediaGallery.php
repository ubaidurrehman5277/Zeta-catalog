<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MediaGallery extends Model
{
    use HasFactory;

    public $table = 'media_gallery';

    protected $fillable = ['file_path', 'file_hash', 'width', 'height', 'filesize'];

    public function productMedia()
    {
        return $this->hasMany(ProductMedia::class);
    }
}
