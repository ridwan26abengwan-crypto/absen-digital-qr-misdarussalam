<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'full_name',
        'nip_nuptk',
        'gender',
        'address',
        'phone',
        'email',
        'position',
        'photo_path',
        'can_manual_attendance',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'can_manual_attendance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    public function activeClassrooms(): HasMany
    {
        $activeYear = SchoolYear::active();

        return $this->hasMany(Classroom::class, 'homeroom_teacher_id')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id));
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }
}
