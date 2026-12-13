<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'allow_outside_schedule',
        'require_active_student',
        'auto_mark_absent',
        'allow_teacher_manual_attendance',
        'allow_headmaster_edit',
        'allow_forgot_password',
        'require_admin_otp',
        'timezone',
        'policy_notes',
    ];

    protected function casts(): array
    {
        return [
            'allow_outside_schedule' => 'boolean',
            'require_active_student' => 'boolean',
            'auto_mark_absent' => 'boolean',
            'allow_teacher_manual_attendance' => 'boolean',
            'allow_headmaster_edit' => 'boolean',
            'allow_forgot_password' => 'boolean',
            'require_admin_otp' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::first() ?? static::create([
            'timezone' => 'Asia/Jakarta',
            'allow_teacher_manual_attendance' => true,
            'require_active_student' => true,
            'allow_forgot_password' => true,
        ]);
    }
}
