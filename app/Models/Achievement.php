<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    protected $fillable = [
        'code',
        'title',
        'description',
        'metric',
        'target',
        'reward_points',
        'reward_product_id',
        'is_active',
    ];

    protected $casts = [
        'target' => 'integer',
        'reward_points' => 'integer',
        'reward_product_id' => 'integer',
    ];

    public function getIsActiveAttribute($value)
    {
        return (bool) $value;
    }

    public function rewardProduct()
    {
        return $this->belongsTo(Product::class, 'reward_product_id');
    }
}
