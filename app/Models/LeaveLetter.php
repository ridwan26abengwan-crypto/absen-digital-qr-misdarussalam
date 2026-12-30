<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveLetter extends Model
{
    public const STATUS_PENDING_ADMIN = 'pending_admin';
    public const STATUS_PENDING_HEADMASTER = 'pending_headmaster';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const TYPE_LABELS = [
        'izin_tidak_masuk' => 'SURAT IZIN TIDAK MASUK MADRASAH',
        'izin_sakit' => 'SURAT KETERANGAN IZIN SAKIT',
        'izin_pulang_awal' => 'SURAT IZIN MENINGGALKAN PELAJARAN / PULANG AWAL',
        'dispensasi' => 'SURAT DISPENSASI KEGIATAN PESERTA DIDIK',
    ];

    protected $fillable = [
        'student_id',
        'requested_by',
        'approved_by',
        'admin_approved_by',
        'admin_approved_at',
        'headmaster_approved_by',
        'headmaster_approved_at',
        'letter_type',
        'letter_number',
        'start_date',
        'end_date',
        'leave_time',
        'parent_name',
        'parent_phone',
        'reason',
        'status',
        'admin_notes',
        'headmaster_notes',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'admin_approved_at' => 'datetime',
            'headmaster_approved_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function adminApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_approved_by');
    }

    public function headmasterApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'headmaster_approved_by');
    }

    public function getLetterTitleAttribute(): string
    {
        return self::TYPE_LABELS[$this->letter_type] ?? 'SURAT IZIN PESERTA DIDIK';
    }
}
