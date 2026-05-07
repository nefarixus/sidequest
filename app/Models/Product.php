<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public $timestamps = true;

    protected $fillable = [
        'name',
        'img',
        'description',
        'price',
        'rating',
    ];

    protected $casts = [
        'price'  => 'decimal:2',
        'rating' => 'decimal:2',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_products', 'product_id', 'user_id')
            ->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Пересчитать рейтинг товара на основе одобренных отзывов и сохранить.
     */
    public function recalculateRating(): void
    {
        $avg = $this->reviews()
            ->where('status', 'approved')
            ->avg('rating');

        $this->rating = $avg ? round($avg, 2) : 0.00;
        $this->saveQuietly();
    }
}
