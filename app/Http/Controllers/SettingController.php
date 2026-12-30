<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSchedule;
use App\Models\AttendanceSetting;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\Role;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function school(): View
    {
        $school = SchoolSetting::current();
        $schoolYears = SchoolYear::orderByDesc('is_active')->orderByDesc('id')->get();

        return view('settings.school', compact('school', 'schoolYears'));
    }

    public function updateSchool(Request $request): RedirectResponse
    {
        $school = SchoolSetting::current();

        $validated = $request->validate([
            'foundation_name' => ['required', 'string', 'max:150'],
            'school_name' => ['required', 'string', 'max:150'],
            'madrasah_level' => ['required', 'string', 'max:100'],
            'nsm' => ['nullable', 'string', 'max:50'],
            'npsn' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'website' => ['nullable', 'string', 'max:120'],
            'headmaster_name' => ['nullable', 'string', 'max:120'],
            'headmaster_nip' => ['nullable', 'string', 'max:50'],
            'card_header_title' => ['required', 'string', 'max:100'],
            'card_footer_text' => ['required', 'string', 'max:100'],
            'tagline' => ['required', 'string', 'max:160'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ]);

        $logoPath = $school->logo_path;
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('school', 'public');
        }

        $school->update(array_merge(
            collect($validated)->except('logo')->toArray(),
            ['logo_path' => $logoPath]
        ));

        AuditLogService::record('settings.school_updated', 'Memperbarui identitas madrasah.', $school);

        return back()->with('success', 'Identitas madrasah berhasil diperbarui.');
    }

    public function storeSchoolYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($validated, $isActive) {
            if ($isActive) {
                SchoolYear::query()->update(['is_active' => false]);
            }

            SchoolYear::updateOrCreate(
                ['name' => trim($validated['name']), 'semester' => $validated['semester']],
                [
                    'start_date' => $validated['start_date'] ?? null,
                    'end_date' => $validated['end_date'] ?? null,
                    'is_active' => $isActive,
                ]
            );
        });

        AuditLogService::record('settings.school_year_saved', "Menambahkan/memperbarui tahun pelajaran {$validated['name']} ({$validated['semester']})");

        return back()->with('success', 'Data tahun pelajaran berhasil disimpan.');
    }

    public function activateSchoolYear(SchoolYear $schoolYear): RedirectResponse
    {
        DB::transaction(function () use ($schoolYear) {
            SchoolYear::query()->update(['is_active' => false]);
            $schoolYear->update(['is_active' => true]);
        });

        AuditLogService::record('settings.school_year_activated', "Mengaktifkan tahun pelajaran {$schoolYear->label}", $schoolYear);

        return back()->with('success', "Tahun pelajaran {$schoolYear->label} sekarang aktif.");
    }

    public function attendance(): View
    {
        $schedule = AttendanceSchedule::active() ?? AttendanceSchedule::create([
            'name' => 'Jadwal Reguler Pagi MI',
            'start_time' => '06:00:00',
            'on_time_deadline' => '07:15:00',
            'late_deadline' => '09:00:00',
            'active_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
            'is_active' => true,
        ]);

        $settings = AttendanceSetting::current();
        $holidays = Holiday::orderByDesc('holiday_date')->get();

        return view('settings.attendance', compact('schedule', 'settings', 'holidays'));
    }

    public function updateAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'start_time' => ['required', 'date_format:H:i'],
            'on_time_deadline' => ['required', 'date_format:H:i'],
            'late_deadline' => ['required', 'date_format:H:i'],
            'active_days' => ['required', 'array', 'min:1'],
            'active_days.*' => [Rule::in(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])],
            'timezone' => ['required', 'string', 'max:50'],
            'policy_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $schedule = AttendanceSchedule::active();
        if ($schedule) {
            $schedule->update([
                'name' => $validated['name'],
                'start_time' => $validated['start_time'] . ':00',
                'on_time_deadline' => $validated['on_time_deadline'] . ':00',
                'late_deadline' => $validated['late_deadline'] . ':00',
                'active_days' => $validated['active_days'],
            ]);
        }

        $settings = AttendanceSetting::current();
        $settings->update([
            'allow_outside_schedule' => $request->boolean('allow_outside_schedule'),
            'require_active_student' => $request->boolean('require_active_student'),
            'auto_mark_absent' => $request->boolean('auto_mark_absent'),
            'allow_teacher_manual_attendance' => $request->boolean('allow_teacher_manual_attendance'),
            'allow_headmaster_edit' => $request->boolean('allow_headmaster_edit'),
            'timezone' => $validated['timezone'],
            'policy_notes' => $validated['policy_notes'] ?? null,
        ]);

        AuditLogService::record('settings.attendance_updated', 'Memperbarui jadwal dan kebijakan absensi.', $settings);

        return back()->with('success', 'Pengaturan jadwal dan kebijakan absensi berhasil disimpan.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:holidays,holiday_date'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'holiday_date.unique' => 'Tanggal libur tersebut sudah terdaftar.',
        ]);

        $holiday = Holiday::create([
            'holiday_date' => $validated['holiday_date'],
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        AuditLogService::record('settings.holiday_created', "Menambahkan hari libur: {$holiday->title} ({$holiday->holiday_date->format('Y-m-d')})", $holiday);

        return back()->with('success', 'Tanggal libur berhasil ditambahkan.');
    }

    public function destroyHoliday(Holiday $holiday): RedirectResponse
    {
        AuditLogService::record('settings.holiday_deleted', "Menghapus hari libur {$holiday->title}", $holiday);
        $holiday->delete();

        return back()->with('success', 'Tanggal libur berhasil dihapus.');
    }

    public function accounts(): View
    {
        $users = User::with('role')->orderBy('role_id')->orderBy('name')->get();
        $roles = Role::orderBy('id')->get();

        return view('settings.accounts', compact('users', 'roles'));
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[\pL\pN\s._-]+$/u', 'unique:users,username'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'otp_enabled' => ['nullable', 'boolean'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, spasi, titik (.), tanda hubung (-), atau garis bawah (_).',
        ]);

        $user = User::create([
            'role_id' => $validated['role_id'],
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'otp_enabled' => $request->boolean('otp_enabled'),
        ]);

        AuditLogService::record('account.created', "Membuat akun pengguna {$user->name} ({$user->email})", $user);

        return back()->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function updateAccount(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[\pL\pN\s._-]+$/u', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
            'otp_enabled' => ['nullable', 'boolean'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, spasi, titik (.), tanda hubung (-), atau garis bawah (_).',
        ]);

        $data = [
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => trim($validated['email']),
            'role_id' => $validated['role_id'],
            'is_active' => $user->id === Auth::id() ? true : $request->boolean('is_active'),
            'otp_enabled' => $request->boolean('otp_enabled'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        AuditLogService::record('account.updated', "Memperbarui akun {$user->name}", $user);

        return back()->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function security(Request $request): View
    {
        $settings = AttendanceSetting::current();
        $auditLogs = AuditLog::with('user')
            ->when($request->input('action'), fn ($q, $action) => $q->where('action', 'like', "%{$action}%"))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('settings.security', compact('settings', 'auditLogs'));
    }

    public function updateSecurity(Request $request): RedirectResponse
    {
        $settings = AttendanceSetting::current();
        $settings->update([
            'require_admin_otp' => $request->boolean('require_admin_otp'),
            'allow_forgot_password' => $request->boolean('allow_forgot_password'),
        ]);

        AuditLogService::record('settings.security_updated', 'Memperbarui kebijakan keamanan dan OTP Admin.', $settings);

        return back()->with('success', 'Pengaturan keamanan berhasil diperbarui.');
    }

    public function backupDatabase(): StreamedResponse
    {
        AuditLogService::record('system.database_backup', 'Mengunduh backup database aplikasi.');

        $tables = [
            'roles', 'users', 'school_years', 'teachers', 'classrooms',
            'students', 'student_class_assignments', 'qr_codes',
            'attendance_schedules', 'attendance_settings', 'attendance_records',
            'holidays', 'school_settings', 'notifications', 'audit_logs',
        ];

        $filename = 'backup-mis-darussalam-' . now('Asia/Jakarta')->format('Ymd-His') . '.sql';

        return response()->streamDownload(function () use ($tables) {
            echo "-- MIS DARUSSALAM ABSENSI DIGITAL - DATABASE BACKUP\n";
            echo "-- Generated at: " . now('Asia/Jakarta')->toDateTimeString() . " WIB\n\n";
            echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                $rows = DB::table($table)->get();
                echo "-- Table: `{$table}` (" . count($rows) . " rows)\n";
                if ($rows->isEmpty()) {
                    continue;
                }

                $columns = array_keys((array) $rows->first());
                $colList = '`' . implode('`, `', $columns) . '`';

                foreach ($rows as $row) {
                    $values = [];
                    foreach ((array) $row as $val) {
                        if ($val === null) {
                            $values[] = 'NULL';
                        } elseif (is_numeric($val) && ! is_string($val)) {
                            $values[] = $val;
                        } else {
                            $escaped = str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", "\\r", "\\n"], (string) $val);
                            $values[] = "'{$escaped}'";
                        }
                    }
                    echo "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $values) . ");\n";
                }
                echo "\n";
            }

            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, $filename, [
            'Content-Type' => 'application/sql',
        ]);
    }
}
