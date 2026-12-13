<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSchedule;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\QrCode;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public const CODE_SUCCESS = 'ABSENSI_BERHASIL';
    public const CODE_ALREADY_RECORDED = 'SISWA_SUDAH_ABSEN';
    public const CODE_INVALID_QR = 'QR_CODE_TIDAK_VALID';
    public const CODE_INACTIVE_QR = 'QR_CODE_TIDAK_AKTIF';
    public const CODE_OUTSIDE_SCHEDULE = 'ABSENSI_DI_LUAR_JADWAL';
    public const CODE_INACTIVE_STUDENT = 'SISWA_TIDAK_AKTIF';
    public const CODE_NO_CLASS = 'SISWA_BELUM_ADA_KELAS';

    /**
     * Process QR code scan safely inside a DB transaction with duplicate prevention.
     */
    public function processQrScan(string $token, ?User $actor = null, ?int $filterClassroomId = null): array
    {
        $token = trim($token);
        if ($token === '') {
            return $this->fail(self::CODE_INVALID_QR, 'QR CODE TIDAK VALID', 'Token QR Code kosong atau tidak terbaca.');
        }

        $settings = AttendanceSetting::current();
        $timezone = $settings->timezone ?: 'Asia/Jakarta';
        $now = Carbon::now($timezone);
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        // 1. Validate QR token in database
        $qrCode = QrCode::with('student.activeClassAssignment.classroom')->where('token', $token)->first();
        if (! $qrCode) {
            return $this->fail(self::CODE_INVALID_QR, 'QR CODE TIDAK VALID', 'Token QR Code tidak terdaftar pada sistem madrasah.');
        }

        // 2. Ensure QR is still active (not revoked/regenerated)
        if (! $qrCode->is_active) {
            return $this->fail(
                self::CODE_INACTIVE_QR,
                'QR CODE TIDAK AKTIF',
                'Kartu QR Code ini sudah dinonaktifkan karena telah dibuat ulang. Gunakan kartu terbaru.'
            );
        }

        $student = $qrCode->student;
        if (! $student) {
            return $this->fail(self::CODE_INVALID_QR, 'QR CODE TIDAK VALID', 'Data peserta didik tidak ditemukan.');
        }

        // 3. Ensure student is active
        if ($settings->require_active_student && ! $student->is_active) {
            return $this->fail(
                self::CODE_INACTIVE_STUDENT,
                'PESERTA DIDIK NONAKTIF',
                "Status peserta didik {$student->full_name} sedang tidak aktif."
            );
        }

        $activeYear = SchoolYear::active();
        $assignment = $student->classAssignments()
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->where('is_active', true)
            ->with('classroom')
            ->first();

        if (! $assignment || ! $assignment->classroom) {
            return $this->fail(
                self::CODE_NO_CLASS,
                'KELAS BELUM DITETAPKAN',
                "Peserta didik {$student->full_name} belum ditempatkan pada rombel tahun pelajaran aktif."
            );
        }

        if ($filterClassroomId && (int) $assignment->classroom_id !== (int) $filterClassroomId) {
            return $this->fail(
                self::CODE_OUTSIDE_SCHEDULE,
                'KELAS TIDAK SESUAI FILTER',
                "{$student->full_name} terdaftar di kelas {$assignment->classroom->name}, bukan kelas yang dipilih."
            );
        }

        // If actor is a Guru, restrict scanning to assigned classrooms
        if ($actor && $actor->isGuru()) {
            $teacherId = $actor->teacher?->id;
            if (! $teacherId || (int) $assignment->classroom->homeroom_teacher_id !== (int) $teacherId) {
                return $this->fail(
                    self::CODE_OUTSIDE_SCHEDULE,
                    'AKSES KELAS DIBATASI',
                    'Anda hanya dapat memindai peserta didik pada kelas binaan Anda.'
                );
            }
        }

        // 4. Validate active schedule & holidays
        $holiday = Holiday::where('holiday_date', $today)->where('is_active', true)->first();
        if ($holiday && ! $settings->allow_outside_schedule) {
            return $this->fail(
                self::CODE_OUTSIDE_SCHEDULE,
                'ABSENSI DI LUAR JADWAL',
                "Hari ini ({$holiday->title}) tercatat sebagai hari libur madrasah."
            );
        }

        $schedule = AttendanceSchedule::active();
        $determinedStatus = AttendanceRecord::STATUS_HADIR;

        if ($schedule) {
            $dayCode = $now->format('D'); // Mon, Tue, Wed...
            $activeDays = $schedule->active_days ?? [];
            $isActiveDay = in_array($dayCode, $activeDays, true);

            if (! $isActiveDay && ! $settings->allow_outside_schedule) {
                return $this->fail(
                    self::CODE_OUTSIDE_SCHEDULE,
                    'ABSENSI DI LUAR JADWAL',
                    'Hari ini bukan hari aktif kegiatan belajar madrasah.'
                );
            }

            if (! $settings->allow_outside_schedule) {
                if ($currentTime < $schedule->start_time || $currentTime > $schedule->late_deadline) {
                    return $this->fail(
                        self::CODE_OUTSIDE_SCHEDULE,
                        'ABSENSI DI LUAR JADWAL',
                        "Pemindaian hanya aktif pukul " . substr($schedule->start_time, 0, 5) . " - " . substr($schedule->late_deadline, 0, 5) . " WIB."
                    );
                }
            }

            if ($currentTime > $schedule->on_time_deadline) {
                $determinedStatus = AttendanceRecord::STATUS_TERLAMBAT;
            }
        }

        // 5 & 6. Check existing attendance and save atomically inside transaction
        try {
            $result = DB::transaction(function () use ($student, $assignment, $activeYear, $qrCode, $actor, $today, $currentTime, $determinedStatus) {
                $existing = AttendanceRecord::where('student_id', $student->id)
                    ->where('attendance_date', $today)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return [
                        'already' => true,
                        'record' => $existing,
                    ];
                }

                $record = AttendanceRecord::create([
                    'student_id' => $student->id,
                    'classroom_id' => $assignment->classroom_id,
                    'school_year_id' => $activeYear?->id ?? $assignment->school_year_id,
                    'qr_code_id' => $qrCode->id,
                    'recorded_by' => $actor?->id,
                    'attendance_date' => $today,
                    'check_in_time' => $currentTime,
                    'status' => $determinedStatus,
                    'method' => 'QR',
                    'notes' => $determinedStatus === AttendanceRecord::STATUS_TERLAMBAT
                        ? 'Terlambat melewati batas waktu masuk'
                        : 'Hadir tepat waktu via QR Code',
                ]);

                return [
                    'already' => false,
                    'record' => $record,
                ];
            });
        } catch (QueryException $e) {
            // Catch race-condition unique constraint violation (23000 / 1062)
            $existing = AttendanceRecord::where('student_id', $student->id)
                ->where('attendance_date', $today)
                ->first();

            return $this->alreadyResponse($student, $assignment->classroom->name, $existing, $now);
        }

        if ($result['already']) {
            return $this->alreadyResponse($student, $assignment->classroom->name, $result['record'], $now);
        }

        /** @var AttendanceRecord $record */
        $record = $result['record'];

        AuditLogService::record(
            'attendance.qr_scan',
            "Absensi QR {$record->status} untuk {$student->full_name} ({$assignment->classroom->name})",
            $record,
            null,
            ['status' => $record->status, 'time' => $record->check_in_time],
            $actor?->id
        );

        if ($record->status === AttendanceRecord::STATUS_TERLAMBAT) {
            AppNotification::create([
                'user_id' => null,
                'title' => 'Keterlambatan Peserta Didik',
                'message' => "{$student->full_name} ({$assignment->classroom->name}) tercatat terlambat pada pukul " . substr($record->check_in_time, 0, 5) . ' WIB.',
                'type' => 'warning',
            ]);
        }

        return [
            'ok' => true,
            'code' => self::CODE_SUCCESS,
            'title' => 'ABSENSI BERHASIL',
            'message' => "{$student->full_name} tercatat {$record->status} pada pukul " . substr($record->check_in_time, 0, 5) . ' WIB.',
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'full_name' => $student->full_name,
                'gender' => $student->gender,
                'classroom' => $assignment->classroom->name,
                'photo_url' => $student->photo_url,
            ],
            'attendance' => [
                'date' => $now->translatedFormat('d F Y'),
                'time' => substr($record->check_in_time, 0, 5) . ' WIB',
                'status' => $record->status,
                'method' => $record->method,
            ],
        ];
    }

    private function alreadyResponse(Student $student, string $classroomName, ?AttendanceRecord $existing, Carbon $now): array
    {
        $timeLabel = $existing?->check_in_time ? substr($existing->check_in_time, 0, 5) . ' WIB' : '-';

        return [
            'ok' => false,
            'code' => self::CODE_ALREADY_RECORDED,
            'title' => 'SISWA SUDAH ABSEN',
            'message' => "{$student->full_name} sudah tercatat {$existing?->status} hari ini pada {$timeLabel}.",
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'full_name' => $student->full_name,
                'gender' => $student->gender,
                'classroom' => $classroomName,
                'photo_url' => $student->photo_url,
            ],
            'attendance' => [
                'date' => $now->translatedFormat('d F Y'),
                'time' => $timeLabel,
                'status' => $existing?->status ?? '-',
                'method' => $existing?->method ?? '-',
            ],
        ];
    }

    private function fail(string $code, string $title, string $message): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'student' => null,
            'attendance' => null,
        ];
    }
}
