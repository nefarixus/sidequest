<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductScreenshot extends Model
{
    use HasFactory;

    protected $table = 'product_screenshots';

    protected $fillable = [
        'product_id',
        'image_url',
        'sort_order',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}