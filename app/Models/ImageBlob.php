<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImageBlob extends Model
{
    protected $fillable = [
        'mime_type',
        'path',
        'data',
    ];
}
