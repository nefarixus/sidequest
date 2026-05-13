<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'img',
        'sort_order',
        'is_active',
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'category_product');
    }
}