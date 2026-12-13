<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentClassAssignment;
use App\Models\Teacher;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user()->load('role', 'teacher');
        $schoolYears = SchoolYear::orderByDesc('is_active')->orderByDesc('id')->get();
        $selectedYearId = $request->input('school_year_id', SchoolYear::active()?->id);

        $classroomsQuery = Classroom::with(['schoolYear', 'homeroomTeacher'])
            ->withCount(['activeAssignments as student_count'])
            ->when($selectedYearId, fn ($q) => $q->where('school_year_id', $selectedYearId))
            ->when($user->isGuru(), fn ($q) => $q->where('homeroom_teacher_id', $user->teacher?->id ?? 0))
            ->orderBy('grade_level')
            ->orderBy('name');

        $classrooms = $classroomsQuery->get();
        $teachers = Teacher::where('is_active', true)->orderBy('full_name')->get();

        return view('classrooms.index', compact('classrooms', 'schoolYears', 'selectedYearId', 'teachers'));
    }

    public function show(Classroom $classroom): View
    {
        $user = Auth::user()->load('teacher');
        if ($user->isGuru() && (int) $classroom->homeroom_teacher_id !== (int) $user->teacher?->id) {
            abort(403, 'Anda hanya dapat mengakses kelas yang menjadi tanggung jawab Anda.');
        }

        $classroom->load([
            'schoolYear',
            'homeroomTeacher',
            'activeAssignments.student.activeQrCode',
        ]);

        $allClassrooms = Classroom::where('school_year_id', $classroom->school_year_id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $assignedIds = StudentClassAssignment::where('school_year_id', $classroom->school_year_id)
            ->where('is_active', true)
            ->pluck('student_id');

        $unassignedStudents = Student::where('is_active', true)
            ->whereNotIn('id', $assignedIds)
            ->orderBy('full_name')
            ->get();

        return view('classrooms.show', compact('classroom', 'allClassrooms', 'unassignedStudents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $activeYearId = $request->input('school_year_id', SchoolYear::active()?->id);

        $validated = $request->validate([
            'school_year_id' => ['required', 'exists:school_years,id'],
            'grade_level' => ['required', 'integer', 'between:1,6'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms', 'name')->where(fn ($q) => $q->where('school_year_id', $activeYearId)->whereNull('deleted_at')),
            ],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'capacity' => ['nullable', 'integer', 'min:5', 'max:60'],
        ], [
            'name.unique' => 'Nama rombel sudah ada pada tahun pelajaran tersebut.',
        ]);

        $classroom = Classroom::create([
            'school_year_id' => $validated['school_year_id'],
            'grade_level' => $validated['grade_level'],
            'name' => trim($validated['name']),
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
            'capacity' => $validated['capacity'] ?? 32,
        ]);

        AuditLogService::record('classroom.created', "Menambahkan rombel {$classroom->name} (Tingkat {$classroom->grade_level})", $classroom);

        return redirect()->route('classrooms.index')->with('success', "Kelas / Rombel {$classroom->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'grade_level' => ['required', 'integer', 'between:1,6'],
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms', 'name')
                    ->ignore($classroom->id)
                    ->where(fn ($q) => $q->where('school_year_id', $classroom->school_year_id)->whereNull('deleted_at')),
            ],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
            'capacity' => ['nullable', 'integer', 'min:5', 'max:60'],
        ]);

        $classroom->update([
            'grade_level' => $validated['grade_level'],
            'name' => trim($validated['name']),
            'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
            'capacity' => $validated['capacity'] ?? 32,
        ]);

        AuditLogService::record('classroom.updated', "Memperbarui rombel {$classroom->name}", $classroom);

        return redirect()->route('classrooms.index')->with('success', "Kelas {$classroom->name} berhasil diperbarui.");
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        $hasAssignments = $classroom->assignments()->exists();
        $hasAttendance = $classroom->attendanceRecords()->exists();

        if ($hasAssignments || $hasAttendance) {
            return back()->with('error', "Kelas {$classroom->name} tidak dapat dihapus karena masih memiliki data siswa atau riwayat absensi terkait.");
        }

        $name = $classroom->name;
        AuditLogService::record('classroom.deleted', "Menghapus kelas {$name}", $classroom);
        $classroom->delete();

        return redirect()->route('classrooms.index')->with('success', "Kelas {$name} berhasil dihapus.");
    }

    public function assignStudent(Request $request, Classroom $classroom): RedirectResponse
    {
        $request->validate([
            'student_id' => ['required', 'exists:students,id'],
        ]);

        DB::transaction(function () use ($request, $classroom) {
            StudentClassAssignment::updateOrCreate(
                [
                    'student_id' => $request->input('student_id'),
                    'school_year_id' => $classroom->school_year_id,
                ],
                [
                    'classroom_id' => $classroom->id,
                    'is_active' => true,
                    'assigned_at' => now(),
                ]
            );
        });

        AuditLogService::record('classroom.student_assigned', "Menempatkan siswa ID {$request->input('student_id')} ke kelas {$classroom->name}", $classroom);

        return back()->with('success', 'Peserta didik berhasil ditempatkan di kelas ini.');
    }

    public function moveStudent(Request $request, Classroom $classroom): RedirectResponse
    {
        $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'target_classroom_id' => ['required', 'exists:classrooms,id', 'different:' . $classroom->id],
        ]);

        $targetClassroom = Classroom::findOrFail($request->input('target_classroom_id'));

        StudentClassAssignment::updateOrCreate(
            [
                'student_id' => $request->input('student_id'),
                'school_year_id' => $targetClassroom->school_year_id,
            ],
            [
                'classroom_id' => $targetClassroom->id,
                'is_active' => true,
                'assigned_at' => now(),
            ]
        );

        AuditLogService::record(
            'classroom.student_moved',
            "Memindahkan siswa ID {$request->input('student_id')} dari {$classroom->name} ke {$targetClassroom->name}",
            $targetClassroom
        );

        return back()->with('success', "Peserta didik berhasil dipindahkan ke {$targetClassroom->name}.");
    }
}
