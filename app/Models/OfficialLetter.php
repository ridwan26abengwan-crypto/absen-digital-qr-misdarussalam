<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialLetter extends Model
{
    public const STATUS_SENT_TO_ADMIN = 'sent_to_admin';
    public const STATUS_SENT_TO_TEACHER = 'sent_to_teacher';

    public const CATEGORIES = [
        'sp_1' => 'Surat Peringatan Pertama (SP-1)',
        'sp_2' => 'Surat Peringatan Kedua (SP-2)',
        'sp_3' => 'Surat Peringatan Ketiga dan Terakhir (SP-3)',
        'panggilan_wali' => 'Surat Pemanggilan Orang Tua / Wali Murid',
        'tugas_operator' => 'Surat Tugas Operator Madrasah',
        'tugas_guru' => 'Surat Penugasan Guru (Pembelajaran)',
        'tugas_bimtek' => 'Surat Tugas Pelatihan / Bimtek',
        'lainnya' => 'Surat Resmi Lainnya',
    ];

    public const CATEGORY_CODES = [
        'sp_1' => 'SP-1',
        'sp_2' => 'SP-2',
        'sp_3' => 'SP-3',
        'panggilan_wali' => 'PWM',
        'tugas_operator' => 'ST',
        'tugas_guru' => 'SPG',
        'tugas_bimtek' => 'SPT',
        'lainnya' => 'SR',
    ];

    protected $fillable = [
        'created_by',
        'forwarded_by',
        'target_user_id',
        'student_id',
        'teacher_id',
        'category',
        'letter_number',
        'subject',
        'recipient_name',
        'recipient_position',
        'event_date',
        'event_end_date',
        'event_time',
        'event_location',
        'body',
        'status',
        'forwarded_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'event_end_date' => 'date',
            'forwarded_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function forwarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Surat Resmi Madrasah';
    }
}
