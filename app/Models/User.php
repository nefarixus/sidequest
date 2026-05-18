<?php

namespace App\Models;

use App\Models\Product;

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
        if (str_starts_with($this->avatar, 'blob:')) {
            return '/api/images/' . substr($this->avatar, 5);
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
        return $this->notifications()->where('is_read', false);
    }
}
