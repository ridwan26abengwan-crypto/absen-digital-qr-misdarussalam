<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSchedule;
use App\Models\AttendanceSetting;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user()->load('role', 'teacher');
        $school = SchoolSetting::current();
        $schedule = AttendanceSchedule::active();
        $settings = AttendanceSetting::current();
        $activeYear = SchoolYear::active();

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->when($user->isGuru(), fn ($q) => $q->where('homeroom_teacher_id', $user->teacher?->id ?? 0))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $today = Carbon::now($settings->timezone ?: 'Asia/Jakarta')->toDateString();
        $recentScans = AttendanceRecord::with(['student', 'classroom'])
            ->where('attendance_date', $today)
            ->when($user->isGuru(), fn ($q) => $q->whereIn('classroom_id', $classrooms->pluck('id')))
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $studentsForQuickSearch = Student::with(['activeClassAssignment.classroom', 'activeQrCode'])
            ->where('is_active', true)
            ->when($user->isGuru(), fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->whereIn('classroom_id', $classrooms->pluck('id'))))
            ->orderBy('full_name')
            ->get(['id', 'nis', 'nisn', 'full_name', 'gender']);

        return view('scan.index', compact(
            'school',
            'schedule',
            'settings',
            'classrooms',
            'recentScans',
            'studentsForQuickSearch'
        ));
    }

    public function process(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:120'],
            'nis' => ['nullable', 'string', 'max:40'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $token = trim((string) ($validated['token'] ?? ''));

        // Allow manual NIS lookup from scanner page
        if ($token === '' && ! empty($validated['nis'])) {
            $student = Student::with('activeQrCode')->where('nis', trim($validated['nis']))->first();
            if (! $student || ! $student->activeQrCode) {
                return response()->json([
                    'ok' => false,
                    'code' => AttendanceService::CODE_INVALID_QR,
                    'title' => 'QR CODE TIDAK VALID',
                    'message' => 'Peserta didik dengan NIS tersebut tidak ditemukan atau belum memiliki QR aktif.',
                    'student' => null,
                    'attendance' => null,
                ]);
            }
            $token = $student->activeQrCode->token;
        }

        $result = $this->attendanceService->processQrScan(
            $token,
            Auth::user(),
            $validated['classroom_id'] ?? null
        );

        return response()->json($result);
    }
}
