<?php

namespace App\Models;

use App\Models\Accessory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserEquippedAccessory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'slot',
        'accessory_id',
        'equipped_at',
    ];

    protected $casts = [
        'equipped_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function accessory(): BelongsTo
    {
        return $this->belongsTo(Accessory::class);
    }

    public static function equip(int $userId, string $slot, int $accessoryId): void
    {
        static::updateOrCreate(
            ['user_id' => $userId, 'slot' => $slot],
            ['accessory_id' => $accessoryId, 'equipped_at' => now()]
        );
    }

    public static function unequip(int $userId, string $slot): bool
    {
        return static::where('user_id', $userId)
            ->where('slot', $slot)
            ->delete();
    }

    public static function getUserEquipped(int $userId): array
    {
        return static::where('user_id', $userId)
            ->with('accessory')
            ->get()
            ->map(fn($item) => [
                'slot' => $item->slot,
                'accessory' => $item->accessory ? $item->accessory->only([
                    'id', 'name', 'slug', 'type', 'image_url'
                ]) : null
            ])
            ->toArray();
    }
}
