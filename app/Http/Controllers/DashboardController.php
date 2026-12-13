<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentClassAssignment;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user()->load('role', 'teacher');
        $school = SchoolSetting::current();
        $attSetting = AttendanceSetting::current();
        $activeYear = SchoolYear::active();
        $tz = $attSetting->timezone ?: 'Asia/Jakarta';
        $now = Carbon::now($tz);
        $today = $now->toDateString();

        // Scope classrooms & students for Guru vs Admin/Kepala Madrasah
        $teacher = $user->teacher;
        $scopedClassroomIds = null;

        if ($user->isGuru()) {
            $scopedClassroomIds = $teacher
                ? Classroom::where('homeroom_teacher_id', $teacher->id)
                    ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                    ->pluck('id')
                    ->toArray()
                : [];
        }

        // Student count
        if ($scopedClassroomIds !== null) {
            $scopedStudentIds = StudentClassAssignment::whereIn('classroom_id', $scopedClassroomIds)
                ->where('is_active', true)
                ->pluck('student_id')
                ->toArray();
            $totalStudents = Student::whereIn('id', $scopedStudentIds)->where('is_active', true)->count();
        } else {
            $scopedStudentIds = null;
            $totalStudents = Student::where('is_active', true)->count();
        }

        $totalTeachers = Teacher::where('is_active', true)->count();

        // Today's attendance counts
        $todayQuery = AttendanceRecord::where('attendance_date', $today)
            ->when($scopedClassroomIds !== null, fn ($q) => $q->whereIn('classroom_id', $scopedClassroomIds));

        $hadirCount = (clone $todayQuery)->where('status', AttendanceRecord::STATUS_HADIR)->count();
        $terlambatCount = (clone $todayQuery)->where('status', AttendanceRecord::STATUS_TERLAMBAT)->count();
        $sakitCount = (clone $todayQuery)->where('status', AttendanceRecord::STATUS_SAKIT)->count();
        $izinCount = (clone $todayQuery)->where('status', AttendanceRecord::STATUS_IZIN)->count();
        $alpaCount = (clone $todayQuery)->where('status', AttendanceRecord::STATUS_ALPA)->count();
        $totalPresent = $hadirCount + $terlambatCount;
        $attendanceRateToday = $totalStudents > 0 ? round(($totalPresent / $totalStudents) * 100, 1) : 0;

        // Weekly chart (last 7 days)
        $weeklyLabels = [];
        $weeklyHadir = [];
        $weeklyTerlambat = [];
        $weeklyTidakHadir = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayStr = $day->toDateString();
            $weeklyLabels[] = $day->translatedFormat('d M');

            $dayQ = AttendanceRecord::where('attendance_date', $dayStr)
                ->when($scopedClassroomIds !== null, fn ($q) => $q->whereIn('classroom_id', $scopedClassroomIds));

            $weeklyHadir[] = (clone $dayQ)->where('status', AttendanceRecord::STATUS_HADIR)->count();
            $weeklyTerlambat[] = (clone $dayQ)->where('status', AttendanceRecord::STATUS_TERLAMBAT)->count();
            $weeklyTidakHadir[] = (clone $dayQ)->whereIn('status', [
                AttendanceRecord::STATUS_SAKIT,
                AttendanceRecord::STATUS_IZIN,
                AttendanceRecord::STATUS_ALPA,
            ])->count();
        }

        // Monthly chart (last 6 months)
        $monthlyLabels = [];
        $monthlyHadir = [];
        $monthlyTidakHadir = [];
        for ($m = 5; $m >= 0; $m--) {
            $monthDate = $now->copy()->subMonths($m);
            $monthlyLabels[] = $monthDate->translatedFormat('M Y');

            $mQ = AttendanceRecord::whereYear('attendance_date', $monthDate->year)
                ->whereMonth('attendance_date', $monthDate->month)
                ->when($scopedClassroomIds !== null, fn ($q) => $q->whereIn('classroom_id', $scopedClassroomIds));

            $monthlyHadir[] = (clone $mQ)->whereIn('status', [
                AttendanceRecord::STATUS_HADIR,
                AttendanceRecord::STATUS_TERLAMBAT,
            ])->count();

            $monthlyTidakHadir[] = (clone $mQ)->whereIn('status', [
                AttendanceRecord::STATUS_SAKIT,
                AttendanceRecord::STATUS_IZIN,
                AttendanceRecord::STATUS_ALPA,
            ])->count();
        }

        // Per-class attendance stats
        $classrooms = Classroom::with('homeroomTeacher')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->when($scopedClassroomIds !== null, fn ($q) => $q->whereIn('id', $scopedClassroomIds))
            ->withCount(['activeAssignments as student_count'])
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get()
            ->map(function (Classroom $classroom) use ($today) {
                $presentToday = AttendanceRecord::where('classroom_id', $classroom->id)
                    ->where('attendance_date', $today)
                    ->whereIn('status', [AttendanceRecord::STATUS_HADIR, AttendanceRecord::STATUS_TERLAMBAT])
                    ->count();

                $classroom->present_today = $presentToday;
                $classroom->attendance_percentage = $classroom->student_count > 0
                    ? round(($presentToday / $classroom->student_count) * 100, 1)
                    : 0;

                return $classroom;
            });

        // Recent attendance records
        $recentAttendances = AttendanceRecord::with(['student', 'classroom'])
            ->when($scopedClassroomIds !== null, fn ($q) => $q->whereIn('classroom_id', $scopedClassroomIds))
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_time')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        // Guru assigned students list for quick view
        $guruStudents = collect();
        if ($user->isGuru() && $scopedClassroomIds !== null) {
            $guruStudents = Student::with(['activeClassAssignment.classroom', 'activeQrCode'])
                ->whereIn('id', $scopedStudentIds)
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get();
        }

        return view('dashboard.index', compact(
            'user',
            'school',
            'activeYear',
            'now',
            'totalStudents',
            'totalTeachers',
            'hadirCount',
            'terlambatCount',
            'sakitCount',
            'izinCount',
            'alpaCount',
            'totalPresent',
            'attendanceRateToday',
            'weeklyLabels',
            'weeklyHadir',
            'weeklyTerlambat',
            'weeklyTidakHadir',
            'monthlyLabels',
            'monthlyHadir',
            'monthlyTidakHadir',
            'classrooms',
            'recentAttendances',
            'guruStudents'
        ));
    }
}
