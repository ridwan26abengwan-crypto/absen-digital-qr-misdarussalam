<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveLetterController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('role', 'teacher');
        $activeYear = SchoolYear::active();
        $school = SchoolSetting::current();

        $allowedClassroomIds = null;
        if ($user->isGuru()) {
            $allowedClassroomIds = $user->teacher
                ? Classroom::where('homeroom_teacher_id', $user->teacher->id)
                    ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                    ->pluck('id')
                    ->toArray()
                : [];
        }

        $students = Student::with(['activeClassAssignment.classroom'])
            ->where('is_active', true)
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->whereIn('classroom_id', $allowedClassroomIds)))
            ->orderBy('full_name')
            ->get();

        $now = Carbon::now('Asia/Jakarta');
        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $defaultNumber = '421.2/' . str_pad((string) random_int(1, 99), 3, '0', STR_PAD_LEFT) . '/MIS-DS/' . ($romanMonths[$now->month] ?? 'XII') . '/' . $now->year;

        return view('leave-letters.index', compact('students', 'school', 'defaultNumber', 'now'));
    }

    public function generate(Request $request): View|Response
    {
        $user = Auth::user()->load('role', 'teacher');
        $activeYear = SchoolYear::active();
        $school = SchoolSetting::current();
        $attSetting = AttendanceSetting::current();

        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'letter_type' => ['required', Rule::in(['izin_tidak_masuk', 'izin_sakit', 'izin_pulang_awal', 'dispensasi'])],
            'letter_number' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'leave_time' => ['nullable', 'date_format:H:i'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'reason' => ['required', 'string', 'max:500'],
            'format' => ['required', Rule::in(['html', 'pdf'])],
            'sync_attendance' => ['nullable', 'boolean'],
        ]);

        $student = Student::with(['activeClassAssignment.classroom.homeroomTeacher'])->findOrFail($validated['student_id']);

        if ($user->isGuru()) {
            $allowed = $student->activeClassAssignment?->classroom?->homeroom_teacher_id === $user->teacher?->id;
            abort_unless($allowed, 403, 'Anda hanya dapat membuat surat izin untuk peserta didik di kelas binaan Anda.');
        }

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = ! empty($validated['end_date']) ? Carbon::parse($validated['end_date']) : $startDate->copy();

        $typeLabels = [
            'izin_tidak_masuk' => 'SURAT IZIN TIDAK MASUK MADRASAH',
            'izin_sakit' => 'SURAT KETERANGAN IZIN SAKIT',
            'izin_pulang_awal' => 'SURAT IZIN MENINGGALKAN PELAJARAN / PULANG AWAL',
            'dispensasi' => 'SURAT DISPENSASI KEGIATAN PESERTA DIDIK',
        ];

        $canSyncAttendance = $user->isAdmin()
            || ($user->isGuru() && $attSetting->allow_teacher_manual_attendance && $user->teacher?->can_manual_attendance);

        if ($request->boolean('sync_attendance') && $canSyncAttendance && in_array($validated['letter_type'], ['izin_tidak_masuk', 'izin_sakit'], true)) {
            $classroom = $student->activeClassAssignment?->classroom;
            if ($classroom) {
                $status = $validated['letter_type'] === 'izin_sakit'
                    ? AttendanceRecord::STATUS_SAKIT
                    : AttendanceRecord::STATUS_IZIN;

                foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
                    if ($startDate->ne($endDate) && $day->isSunday()) {
                        continue;
                    }
                    $dateStr = $day->toDateString();
                    $payload = [
                        'classroom_id' => $classroom->id,
                        'school_year_id' => $activeYear?->id ?? $classroom->school_year_id,
                        'recorded_by' => $user->id,
                        'check_in_time' => null,
                        'status' => $status,
                        'method' => 'Manual',
                        'notes' => 'Surat Izin (' . $validated['letter_number'] . '): ' . $validated['reason'],
                    ];

                    $existing = AttendanceRecord::where('student_id', $student->id)
                        ->whereDate('attendance_date', $dateStr)
                        ->first();

                    if ($existing) {
                        $existing->update($payload);
                    } else {
                        AttendanceRecord::create(array_merge($payload, [
                            'student_id' => $student->id,
                            'attendance_date' => $dateStr,
                        ]));
                    }
                }
            }
        }

        AuditLogService::record(
            'leave_letter.generated',
            "Membuat {$typeLabels[$validated['letter_type']]} untuk {$student->full_name} ({$validated['letter_number']})",
            $student
        );

        $data = [
            'school' => $school,
            'activeYear' => $activeYear,
            'student' => $student,
            'classroom' => $student->activeClassAssignment?->classroom,
            'letterType' => $validated['letter_type'],
            'letterTitle' => $typeLabels[$validated['letter_type']],
            'letterNumber' => $validated['letter_number'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'leaveTime' => $validated['leave_time'] ?? null,
            'parentName' => ! empty($validated['parent_name']) ? $validated['parent_name'] : ($student->parent_name ?? 'Orang Tua / Wali Murid'),
            'parentPhone' => ! empty($validated['parent_phone']) ? $validated['parent_phone'] : ($student->parent_phone ?? '-'),
            'reason' => $validated['reason'],
            'printedAt' => Carbon::now('Asia/Jakarta'),
        ];

        if ($validated['format'] === 'pdf') {
            $pdf = Pdf::loadView('leave-letters.pdf', $data)->setPaper('a4', 'portrait');
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $student->nis . '-' . $student->full_name);

            return $pdf->stream("surat-izin-{$safeName}.pdf");
        }

        return view('leave-letters.print', $data);
    }
}
