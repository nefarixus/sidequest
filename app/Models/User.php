<?php

namespace App\Models;

use App\Models\Product;
use App\Models\Accessory;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public $timestamps = true;

    protected $fillable = [
        'login',
        'email',
        'email_verified_at',
        'password',
        'role',
        'points_balance',
        'remember_token',
        'vk_id',
        'avatar',
        'bio',
        'last_active_at',
        'experience',
        'level',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'avatar',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'last_active_at' => 'datetime',
    ];

    /**
     * Short URL for API JSON — never embed multi‑MB base64 in /api/user.
     */
    protected function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) {
            return null;
        }
        $url = \App\Services\ImageStorage::publicUrl($this->avatar);
        if ($url) {
            return $url;
        }

        if (str_starts_with($this->avatar, 'data:')) {
            return '/api/user/avatar';
        }

        return $this->avatar;
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'user_products', 'user_id', 'product_id')
            ->withTimestamps();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function unreadNotifications()
    {
        return $this->notifications()->whereBool('is_read', false);
    }

    public function accessories()
    {
        return $this->belongsToMany(Accessory::class, 'user_accessories')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }

    public function equippedAccessories()
    {
        return $this->hasMany(UserEquippedAccessory::class);
    }

    public function getEquippedFrameAttribute()
    {
        return UserEquippedAccessory::where('user_id', $this->id)
            ->where('slot', 'frame')
            ->with('accessory')
            ->first();
    }

    public function getEquippedTitleAttribute()
    {
        return UserEquippedAccessory::where('user_id', $this->id)
            ->where('slot', 'title')
            ->with('accessory')
            ->first();
    }

    public function getEquippedOverlayAttribute()
    {
        $overlay = UserEquippedAccessory::where('user_id', $this->id)
            ->where('slot', 'overlay')
            ->with('accessory')
            ->first();

        if ($overlay?->accessory?->image_url) {
            return $overlay;
        }

        $legacyFrame = UserEquippedAccessory::where('user_id', $this->id)
            ->where('slot', 'frame')
            ->with('accessory')
            ->first();

        if ($legacyFrame?->accessory?->image_url) {
            return $legacyFrame;
        }

        return $overlay ?? $legacyFrame;
    }

    public function getEquippedIconAttribute()
    {
        return UserEquippedAccessory::where('user_id', $this->id)
            ->where('slot', 'icon')
            ->with('accessory')
            ->first();
    }
}
