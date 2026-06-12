<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyQuest extends Model
{
    protected $fillable = [
        'code',
        'title',
        'description',
        'metric',
        'target',
        'reward_points',
        'is_active',
    ];

    protected $casts = [
        'target' => 'integer',
        'reward_points' => 'integer',
    ];

    public function getIsActiveAttribute($value)
    {
        return (bool) $value;
    }
}
