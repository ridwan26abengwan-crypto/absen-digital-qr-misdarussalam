<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\AttendanceRecord;
use App\Models\Classroom;
use App\Models\LeaveLetter;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveLetterController extends Controller
{
    private function generateOfficialNumber(Carbon $date): string
    {
        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $seq = str_pad((string) (LeaveLetter::count() + 1), 3, '0', STR_PAD_LEFT);

        return "421.2/{$seq}/MIS-DS/" . ($romanMonths[$date->month] ?? 'XII') . '/' . $date->year;
    }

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
        $defaultNumber = $this->generateOfficialNumber($now);

        $leaveRequests = LeaveLetter::with([
            'student.activeClassAssignment.classroom',
            'requester',
            'adminApprover',
            'headmasterApprover',
        ])
            ->when($user->isGuru(), fn ($q) => $q->where('requested_by', $user->id))
            ->when($user->isKepalaMadrasah(), fn ($q) => $q->whereIn('status', [
                LeaveLetter::STATUS_PENDING_HEADMASTER,
                LeaveLetter::STATUS_APPROVED,
                LeaveLetter::STATUS_REJECTED,
            ]))
            ->orderByRaw("CASE status
                WHEN 'pending_admin' THEN 0
                WHEN 'pending_headmaster' THEN 1
                WHEN 'approved' THEN 2
                ELSE 3 END")
            ->orderByDesc('id')
            ->paginate(12);

        $pendingAdminCount = LeaveLetter::where('status', LeaveLetter::STATUS_PENDING_ADMIN)->count();
        $pendingHeadmasterCount = LeaveLetter::where('status', LeaveLetter::STATUS_PENDING_HEADMASTER)->count();

        return view('leave-letters.index', compact(
            'students',
            'school',
            'defaultNumber',
            'now',
            'leaveRequests',
            'pendingAdminCount',
            'pendingHeadmasterCount',
            'user'
        ));
    }

    public function submitRequest(Request $request): RedirectResponse
    {
        $user = Auth::user()->load('role', 'teacher');
        $now = Carbon::now('Asia/Jakarta');

        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'parent_name' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:500'],
            'letter_type' => ['nullable', Rule::in(array_keys(LeaveLetter::TYPE_LABELS))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'student_id.required' => 'Pilih peserta didik terlebih dahulu.',
            'parent_name.required' => 'Nama orang tua / wali wajib diisi.',
            'reason.required' => 'Alasan izin wajib diisi.',
        ]);

        $student = Student::with(['activeClassAssignment.classroom'])->findOrFail($validated['student_id']);

        if ($user->isGuru()) {
            $allowed = $student->activeClassAssignment?->classroom?->homeroom_teacher_id === $user->teacher?->id;
            abort_unless($allowed, 403, 'Anda hanya dapat mengajukan surat izin untuk peserta didik di kelas binaan Anda.');
        }

        $startDate = ! empty($validated['start_date']) ? $validated['start_date'] : $now->toDateString();
        $endDate = ! empty($validated['end_date']) ? $validated['end_date'] : $startDate;

        $leaveLetter = LeaveLetter::create([
            'student_id' => $student->id,
            'requested_by' => $user->id,
            'letter_type' => $validated['letter_type'] ?? 'izin_tidak_masuk',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'parent_name' => trim($validated['parent_name']),
            'parent_phone' => $student->parent_phone,
            'reason' => trim($validated['reason']),
            'status' => LeaveLetter::STATUS_PENDING_ADMIN,
        ]);

        AppNotification::create([
            'user_id' => null,
            'title' => 'Pengajuan Surat Izin Baru (Tahap Admin)',
            'message' => "{$user->name} mengajukan surat izin untuk {$student->full_name} (NIS {$student->nis}).",
            'type' => 'info',
        ]);

        AuditLogService::record(
            'leave_letter.requested',
            "Pengajuan surat izin untuk {$student->full_name} (NIS: {$student->nis}) oleh {$user->name}",
            $leaveLetter
        );

        return redirect()->route('leaveLetters.index')->with('success', "Pengajuan surat izin untuk {$student->full_name} berhasil dikirim. Status: Menunggu Persetujuan Admin.");
    }

    /**
     * Tahap 1: Persetujuan Admin -> Diteruskan ke Kepala Madrasah.
     */
    public function approveAdmin(Request $request, LeaveLetter $leaveLetter): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isAdmin(), 403, 'Hanya Admin yang dapat memproses persetujuan tahap 1.');
        abort_unless($leaveLetter->status === LeaveLetter::STATUS_PENDING_ADMIN, 422, 'Pengajuan ini tidak berada pada tahap persetujuan Admin.');

        $validated = $request->validate([
            'letter_number' => ['nullable', 'string', 'max:80'],
            'admin_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $letterNumber = ! empty($validated['letter_number'])
            ? trim($validated['letter_number'])
            : ($leaveLetter->letter_number ?: $this->generateOfficialNumber($now));

        $leaveLetter->update([
            'status' => LeaveLetter::STATUS_PENDING_HEADMASTER,
            'admin_approved_by' => $user->id,
            'admin_approved_at' => now(),
            'letter_number' => $letterNumber,
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        $student = $leaveLetter->student;

        AppNotification::create([
            'user_id' => null,
            'title' => 'Menunggu Persetujuan Kepala Madrasah',
            'message' => "Surat izin {$student?->full_name} ({$letterNumber}) telah disetujui Admin dan menunggu persetujuan Kepala Madrasah.",
            'type' => 'info',
        ]);

        AuditLogService::record(
            'leave_letter.admin_approved',
            "Admin menyetujui dan meneruskan surat izin #{$leaveLetter->id} ({$student?->full_name}) ke Kepala Madrasah.",
            $leaveLetter
        );

        return back()->with('success', "Surat izin {$student?->full_name} disetujui Admin dan diteruskan ke Kepala Madrasah.");
    }

    /**
     * Tahap 2 (Akhir): Persetujuan Kepala Madrasah -> File PDF dikirim ke Guru.
     */
    public function approveHeadmaster(Request $request, LeaveLetter $leaveLetter): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isKepalaMadrasah(), 403, 'Hanya Kepala Madrasah yang dapat memberikan persetujuan akhir.');
        abort_unless($leaveLetter->status === LeaveLetter::STATUS_PENDING_HEADMASTER, 422, 'Pengajuan ini belum disetujui Admin atau sudah diproses.');

        $validated = $request->validate([
            'headmaster_notes' => ['nullable', 'string', 'max:255'],
            'sync_attendance' => ['nullable', 'boolean'],
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $letterNumber = $leaveLetter->letter_number ?: $this->generateOfficialNumber($now);

        $leaveLetter->update([
            'status' => LeaveLetter::STATUS_APPROVED,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'headmaster_approved_by' => $user->id,
            'headmaster_approved_at' => now(),
            'letter_number' => $letterNumber,
            'headmaster_notes' => $validated['headmaster_notes'] ?? null,
        ]);

        $student = $leaveLetter->student()->with('activeClassAssignment.classroom')->first();
        if ($request->boolean('sync_attendance', true) && $student && in_array($leaveLetter->letter_type, ['izin_tidak_masuk', 'izin_sakit'], true)) {
            $this->syncLeaveToAttendance($student, $leaveLetter->letter_type, $letterNumber, $leaveLetter->start_date, $leaveLetter->end_date ?? $leaveLetter->start_date, $leaveLetter->reason, $user->id);
        }

        AppNotification::create([
            'user_id' => $leaveLetter->requested_by,
            'title' => 'Surat Izin Disetujui Kepala Madrasah',
            'message' => "Pengajuan surat izin {$student?->full_name} ({$letterNumber}) telah disetujui Kepala Madrasah. File PDF sudah tersedia untuk diunduh.",
            'type' => 'success',
        ]);

        AuditLogService::record(
            'leave_letter.headmaster_approved',
            "Kepala Madrasah menyetujui surat izin #{$leaveLetter->id} untuk {$student?->full_name} ({$letterNumber}).",
            $leaveLetter
        );

        return back()->with('success', "Surat izin {$student?->full_name} disetujui Kepala Madrasah dan file PDF telah dikirim ke panel guru.");
    }

    public function reject(Request $request, LeaveLetter $leaveLetter): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->hasRole(['admin', 'kepala_madrasah']), 403, 'Anda tidak memiliki izin menolak pengajuan surat.');

        if ($user->isAdmin()) {
            abort_unless($leaveLetter->status === LeaveLetter::STATUS_PENDING_ADMIN, 422, 'Pengajuan tidak dalam antrean Admin.');
        }

        if ($user->isKepalaMadrasah()) {
            abort_unless($leaveLetter->status === LeaveLetter::STATUS_PENDING_HEADMASTER, 422, 'Pengajuan tidak dalam antrean Kepala Madrasah.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $reasonNote = $validated['notes'] ?? ('Pengajuan ditolak oleh ' . ($user->isKepalaMadrasah() ? 'Kepala Madrasah.' : 'Admin.'));

        $leaveLetter->update([
            'status' => LeaveLetter::STATUS_REJECTED,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'admin_notes' => $user->isAdmin() ? $reasonNote : $leaveLetter->admin_notes,
            'headmaster_notes' => $user->isKepalaMadrasah() ? $reasonNote : $leaveLetter->headmaster_notes,
        ]);

        AppNotification::create([
            'user_id' => $leaveLetter->requested_by,
            'title' => 'Pengajuan Surat Izin Ditolak',
            'message' => "Pengajuan surat izin untuk {$leaveLetter->student?->full_name} ditolak: {$reasonNote}",
            'type' => 'warning',
        ]);

        AuditLogService::record(
            'leave_letter.rejected',
            "Menolak pengajuan surat izin #{$leaveLetter->id} untuk {$leaveLetter->student?->full_name} oleh {$user->name}",
            $leaveLetter
        );

        return back()->with('success', 'Pengajuan surat izin telah ditolak.');
    }

    public function downloadPdf(LeaveLetter $leaveLetter): Response
    {
        $user = Auth::user();
        if ($user->isGuru()) {
            abort_unless(
                (int) $leaveLetter->requested_by === (int) $user->id && $leaveLetter->status === LeaveLetter::STATUS_APPROVED,
                403,
                'Surat izin harus disetujui Admin dan Kepala Madrasah terlebih dahulu.'
            );
        } elseif (! $user->hasRole(['admin', 'kepala_madrasah'])) {
            abort(403);
        } else {
            abort_unless($leaveLetter->status === LeaveLetter::STATUS_APPROVED, 403, 'PDF resmi tersedia setelah disetujui Kepala Madrasah.');
        }

        $leaveLetter->load(['student.activeClassAssignment.classroom.homeroomTeacher']);
        $student = $leaveLetter->student;
        $school = SchoolSetting::current();
        $activeYear = SchoolYear::active();

        $data = [
            'school' => $school,
            'activeYear' => $activeYear,
            'student' => $student,
            'classroom' => $student->activeClassAssignment?->classroom,
            'letterType' => $leaveLetter->letter_type,
            'letterTitle' => $leaveLetter->letter_title,
            'letterNumber' => $leaveLetter->letter_number ?: $this->generateOfficialNumber(Carbon::now('Asia/Jakarta')),
            'startDate' => $leaveLetter->start_date,
            'endDate' => $leaveLetter->end_date ?? $leaveLetter->start_date,
            'leaveTime' => $leaveLetter->leave_time,
            'parentName' => $leaveLetter->parent_name,
            'parentPhone' => $leaveLetter->parent_phone ?: ($student->parent_phone ?? '-'),
            'reason' => $leaveLetter->reason,
            'printedAt' => $leaveLetter->headmaster_approved_at?->timezone('Asia/Jakarta') ?? $leaveLetter->approved_at?->timezone('Asia/Jakarta') ?? Carbon::now('Asia/Jakarta'),
        ];

        $pdf = Pdf::loadView('leave-letters.pdf', $data)->setPaper('a4', 'portrait');
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $student->nis . '-' . $student->full_name);

        return $pdf->stream("surat-izin-{$safeName}.pdf");
    }

    public function generate(Request $request): View|Response
    {
        $user = Auth::user()->load('role', 'teacher');
        abort_unless($user->isAdmin(), 403, 'Hanya Admin yang dapat langsung menerbitkan surat izin.');

        $activeYear = SchoolYear::active();
        $school = SchoolSetting::current();

        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'letter_type' => ['required', Rule::in(array_keys(LeaveLetter::TYPE_LABELS))],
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
        $startDate = Carbon::parse($validated['start_date']);
        $endDate = ! empty($validated['end_date']) ? Carbon::parse($validated['end_date']) : $startDate->copy();

        if ($request->boolean('sync_attendance') && in_array($validated['letter_type'], ['izin_tidak_masuk', 'izin_sakit'], true)) {
            $this->syncLeaveToAttendance($student, $validated['letter_type'], $validated['letter_number'], $startDate, $endDate, $validated['reason'], $user->id);
        }

        $leaveLetter = LeaveLetter::create([
            'student_id' => $student->id,
            'requested_by' => $user->id,
            'approved_by' => $user->id,
            'admin_approved_by' => $user->id,
            'admin_approved_at' => now(),
            'letter_type' => $validated['letter_type'],
            'letter_number' => $validated['letter_number'],
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'leave_time' => $validated['leave_time'] ?? null,
            'parent_name' => ! empty($validated['parent_name']) ? $validated['parent_name'] : ($student->parent_name ?? 'Orang Tua / Wali Murid'),
            'parent_phone' => ! empty($validated['parent_phone']) ? $validated['parent_phone'] : ($student->parent_phone ?? '-'),
            'reason' => $validated['reason'],
            'status' => LeaveLetter::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        AuditLogService::record(
            'leave_letter.generated',
            "Membuat {$leaveLetter->letter_title} untuk {$student->full_name} ({$validated['letter_number']})",
            $leaveLetter
        );

        $data = [
            'school' => $school,
            'activeYear' => $activeYear,
            'student' => $student,
            'classroom' => $student->activeClassAssignment?->classroom,
            'letterType' => $validated['letter_type'],
            'letterTitle' => $leaveLetter->letter_title,
            'letterNumber' => $validated['letter_number'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'leaveTime' => $validated['leave_time'] ?? null,
            'parentName' => $leaveLetter->parent_name,
            'parentPhone' => $leaveLetter->parent_phone,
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

    private function syncLeaveToAttendance(
        Student $student,
        string $letterType,
        string $letterNumber,
        Carbon $startDate,
        Carbon $endDate,
        string $reason,
        int $actorId
    ): void {
        $classroom = $student->activeClassAssignment?->classroom;
        if (! $classroom) {
            return;
        }

        $activeYear = SchoolYear::active();
        $status = $letterType === 'izin_sakit'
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
                'recorded_by' => $actorId,
                'check_in_time' => null,
                'status' => $status,
                'method' => 'Manual',
                'notes' => "Surat Izin ({$letterNumber}): {$reason}",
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
