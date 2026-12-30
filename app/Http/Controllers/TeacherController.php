<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Role;
use App\Models\SchoolYear;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $activeYear = SchoolYear::active();

        $teachers = Teacher::with([
            'user.role',
            'classrooms' => fn ($q) => $q->when($activeYear, fn ($yq) => $yq->where('school_year_id', $activeYear->id)),
        ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nip_nuptk', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('position', 'like', "%{$search}%");
                });
            })
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('teachers.index', compact('teachers', 'classrooms', 'search', 'activeYear'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'nip_nuptk' => ['nullable', 'string', 'max:50', 'unique:teachers,nip_nuptk'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'position' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[\pL\pN\s._-]+$/u', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'can_manual_attendance' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $guruRole = Role::where('name', Role::GURU)->firstOrFail();
        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('teachers', 'public') : null;

        $teacher = DB::transaction(function () use ($validated, $guruRole, $photoPath, $request) {
            $isActive = $request->boolean('is_active', true);

            $user = User::create([
                'role_id' => $guruRole->id,
                'name' => trim($validated['full_name']),
                'username' => trim($validated['username']),
                'email' => trim($validated['email']),
                'password' => Hash::make($validated['password']),
                'is_active' => $isActive,
            ]);

            $teacher = Teacher::create([
                'user_id' => $user->id,
                'full_name' => trim($validated['full_name']),
                'nip_nuptk' => ! empty($validated['nip_nuptk']) ? trim($validated['nip_nuptk']) : null,
                'gender' => $validated['gender'],
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => trim($validated['email']),
                'position' => trim($validated['position']),
                'photo_path' => $photoPath,
                'can_manual_attendance' => $request->boolean('can_manual_attendance', true),
                'is_active' => $isActive,
            ]);

            if (! empty($validated['classroom_id'])) {
                Classroom::where('id', $validated['classroom_id'])->update(['homeroom_teacher_id' => $teacher->id]);
            }

            return $teacher;
        });

        AuditLogService::record('teacher.created', "Menambahkan guru & akun {$teacher->full_name} ({$validated['username']})", $teacher);

        return redirect()->route('teachers.index')->with('success', "Data guru {$teacher->full_name} dan akun login berhasil dibuat.");
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'nip_nuptk' => ['nullable', 'string', 'max:50', Rule::unique('teachers', 'nip_nuptk')->ignore($teacher->id)],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($teacher->user_id)],
            'position' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[\pL\pN\s._-]+$/u', Rule::unique('users', 'username')->ignore($teacher->user_id)],
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'can_manual_attendance' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = $teacher->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('teachers', 'public');
        }

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($teacher, $validated, $photoPath, $isActive, $request) {
            $teacher->update([
                'full_name' => trim($validated['full_name']),
                'nip_nuptk' => ! empty($validated['nip_nuptk']) ? trim($validated['nip_nuptk']) : null,
                'gender' => $validated['gender'],
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => trim($validated['email']),
                'position' => trim($validated['position']),
                'photo_path' => $photoPath,
                'can_manual_attendance' => $request->boolean('can_manual_attendance'),
                'is_active' => $isActive,
            ]);

            if ($teacher->user) {
                $teacher->user->update([
                    'name' => trim($validated['full_name']),
                    'username' => trim($validated['username']),
                    'email' => trim($validated['email']),
                    'is_active' => $isActive,
                ]);
            }

            if ($request->has('classroom_id')) {
                $activeYear = SchoolYear::active();
                if ($activeYear) {
                    Classroom::where('school_year_id', $activeYear->id)
                        ->where('homeroom_teacher_id', $teacher->id)
                        ->update(['homeroom_teacher_id' => null]);

                    if (! empty($validated['classroom_id'])) {
                        Classroom::where('id', $validated['classroom_id'])->update(['homeroom_teacher_id' => $teacher->id]);
                    }
                }
            }
        });

        AuditLogService::record('teacher.updated', "Memperbarui data guru {$teacher->full_name}", $teacher);

        return redirect()->route('teachers.index')->with('success', "Data guru {$teacher->full_name} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, Teacher $teacher): RedirectResponse
    {
        $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! $teacher->user) {
            return back()->with('error', 'Guru ini belum memiliki akun login terkait.');
        }

        $teacher->user->update([
            'password' => Hash::make($request->input('new_password')),
        ]);

        AuditLogService::record('teacher.password_reset', "Reset kata sandi akun guru {$teacher->full_name}", $teacher);

        return back()->with('success', "Kata sandi akun {$teacher->full_name} berhasil direset.");
    }

    public function toggleStatus(Teacher $teacher): RedirectResponse
    {
        $newStatus = ! $teacher->is_active;

        DB::transaction(function () use ($teacher, $newStatus) {
            $teacher->update(['is_active' => $newStatus]);
            if ($teacher->user) {
                $teacher->user->update(['is_active' => $newStatus]);
            }
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        AuditLogService::record('teacher.status_toggled', "Akun guru {$teacher->full_name} {$label}.", $teacher);

        return back()->with('success', "Akun guru {$teacher->full_name} berhasil {$label}.");
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $name = $teacher->full_name;
        DB::transaction(function () use ($teacher) {
            Classroom::where('homeroom_teacher_id', $teacher->id)->update(['homeroom_teacher_id' => null]);
            if ($teacher->user) {
                $teacher->user->update(['is_active' => false]);
                $teacher->user->delete();
            }
            $teacher->delete();
        });

        AuditLogService::record('teacher.deleted', "Menghapus data guru {$name}", $teacher);

        return redirect()->route('teachers.index')->with('success', "Data guru {$name} berhasil dihapus.");
    }
}
