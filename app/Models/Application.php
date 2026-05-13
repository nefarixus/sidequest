<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'category_id',
        'developer',
        'publisher',
        'release_date',
        'price',
        'is_free',
        'is_featured',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function filters()
    {
        return $this->belongsToMany(Filter::class, 'application_filters');
    }

    public function screenshots()
    {
        return $this->hasMany(ProductScreenshot::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}