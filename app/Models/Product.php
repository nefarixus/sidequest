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
        'download_file',
        'download_name',
        'description',
        'price',
        'rating',
    ];

    protected $hidden = [
        'download_file',
    ];

    protected $appends = [
        'has_download',
        'img_url',
    ];

    public function getImgUrlAttribute(): ?string
    {
        return \App\Services\ImageStorage::publicUrl($this->img) ?? $this->img;
    }

    public function getHasDownloadAttribute(): bool
    {
        return !empty($this->attributes['download_file'] ?? null);
    }

        protected $casts = [
        'price'  => 'integer',
        'rating' => 'float',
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

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }

    public function scopePublished($query)
    {
        return $query->whereBool('is_active', true);
    }

    public function scopeByCategory($query, $categorySlug)
    {
        return $query->whereHas('categories', function ($q) use ($categorySlug) {
            $q->where('slug', $categorySlug);
        });
    }

    public function scopeByCategories($query, array $categorySlugs)
    {
        return $query->whereHas('categories', function ($q) use ($categorySlugs) {
            $q->whereIn('slug', $categorySlugs);
        });
    }

    public function scopeByTag($query, $tagSlug)
    {
        return $query->whereHas('tags', function ($q) use ($tagSlug) {
            $q->where('slug', $tagSlug);
        });
    }

    public function scopeByTags($query, array $tagSlugs)
    {
        return $query->whereHas('tags', function ($q) use ($tagSlugs) {
            $q->whereIn('slug', $tagSlugs);
        });
    }

    public function scopeSimilar($query, Product $product, $limit = 4)
    {
        $categoryIds = $product->categories()->pluck('id');
        
        if ($categoryIds->isEmpty()) {
            return $query->where('id', '!=', $product->id)
                ->inRandomOrder()
                ->limit($limit);
        }

        return $query->where('id', '!=', $product->id)
            ->whereHas('categories', function ($q) use ($categoryIds) {
                $q->whereIn('categories.id', $categoryIds);
            })
            ->limit($limit);
    }

    /**
     * Пересчитать рейтинг товара на основе одобренных отзывов и сохранить.
     */
    public function recalculateRating(): void
    {
        $avg = $this->reviews()
            ->where('status', 'approved')
            ->avg('rating');

        $this->rating = $avg ? (float) round($avg, 2) : 0.0;
        $this->saveQuietly();
    }
}
