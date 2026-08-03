<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NearbyTaskSetting extends Model
{
    protected $fillable = [
        'default_radius_km',
        'min_radius_km',
        'max_radius_km',
        'refresh_interval_minutes',
        'notification_min_urgency',
        'notifications_enabled',
    ];

    protected function casts(): array
    {
        return [
            'default_radius_km' => 'integer',
            'min_radius_km' => 'integer',
            'max_radius_km' => 'integer',
            'refresh_interval_minutes' => 'integer',
            'notifications_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'default_radius_km' => 50,
            'min_radius_km' => 5,
            'max_radius_km' => 100,
            'refresh_interval_minutes' => 15,
            'notification_min_urgency' => 'high',
            'notifications_enabled' => true,
        ]);
    }
}

