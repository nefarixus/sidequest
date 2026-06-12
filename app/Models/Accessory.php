<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Accessory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'price',
        'image_url',
        'is_rare',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $casts = [];

    public function getIsRareAttribute($value) { return (bool) $value; }
    public function getIsFeaturedAttribute($value) { return (bool) $value; }
    public function getIsActiveAttribute($value) { return (bool) $value; }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_accessories')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }

    public function equippedBy(): HasMany
    {
        return $this->hasMany(UserEquippedAccessory::class);
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->users()->where('user_id', $userId)->exists();
    }

    public function isEquippedBy(int $userId, string $slot): bool
    {
        return UserEquippedAccessory::where('user_id', $userId)
            ->where('accessory_id', $this->id)
            ->where('slot', $slot)
            ->exists();
    }

    public static function getFeatured(): array
    {
        return self::whereBool('is_active', true)
            ->whereBool('is_featured', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get()
            ->toArray();
    }

    public static function getByType(string $type): array
    {
        return self::whereBool('is_active', true)
            ->where('type', $type)
            ->orderBy('sort_order')
            ->get()
            ->toArray();
    }
}
