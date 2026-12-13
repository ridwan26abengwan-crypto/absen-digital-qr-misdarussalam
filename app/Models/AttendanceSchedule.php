<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSchedule extends Model
{
    protected $fillable = [
        'name',
        'start_time',
        'on_time_deadline',
        'late_deadline',
        'active_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'active_days' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->first() ?? static::first();
    }
}
