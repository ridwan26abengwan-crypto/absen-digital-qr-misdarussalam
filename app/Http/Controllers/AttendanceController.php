<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\Classroom;
use App\Models\Holiday;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentClassAssignment;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    private function getAllowedClassroomIds(): ?array
    {
        $user = Auth::user()->load('role', 'teacher');
        $activeYear = SchoolYear::active();

        if (! $user->isGuru()) {
            return null;
        }

        return $user->teacher
            ? Classroom::where('homeroom_teacher_id', $user->teacher->id)
                ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                ->pluck('id')
                ->toArray()
            : [];
    }

    private function canModifyAttendance(): bool
    {
        $user = Auth::user()->load('role', 'teacher');
        $settings = AttendanceSetting::current();

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isKepalaMadrasah()) {
            return (bool) $settings->allow_headmaster_edit;
        }

        if ($user->isGuru()) {
            return (bool) $settings->allow_teacher_manual_attendance && (bool) $user->teacher?->can_manual_attendance;
        }

        return false;
    }

    public function manual(Request $request): View
    {
        abort_unless($this->canModifyAttendance(), 403, 'Anda tidak memiliki izin untuk menginput absensi manual.');

        $activeYear = SchoolYear::active();
        $settings = AttendanceSetting::current();
        $tz = $settings->timezone ?: 'Asia/Jakarta';
        $allowedClassroomIds = $this->getAllowedClassroomIds();

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('id', $allowedClassroomIds))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $selectedClassroomId = $request->input('classroom_id', $classrooms->first()?->id);
        $selectedDate = $request->input('attendance_date', Carbon::now($tz)->toDateString());

        $students = collect();
        $existingMap = collect();

        if ($selectedClassroomId) {
            if ($allowedClassroomIds !== null && ! in_array((int) $selectedClassroomId, $allowedClassroomIds, true)) {
                abort(403, 'Akses kelas dibatasi.');
            }

            $students = Student::where('is_active', true)
                ->whereHas('activeClassAssignment', fn ($q) => $q->where('classroom_id', $selectedClassroomId))
                ->orderBy('full_name')
                ->get();

            $existingMap = AttendanceRecord::where('classroom_id', $selectedClassroomId)
                ->where('attendance_date', $selectedDate)
                ->get()
                ->keyBy('student_id');
        }

        return view('attendance.manual', compact(
            'classrooms',
            'selectedClassroomId',
            'selectedDate',
            'students',
            'existingMap',
            'activeYear'
        ));
    }

    public function storeManual(Request $request): RedirectResponse
    {
        abort_unless($this->canModifyAttendance(), 403, 'Anda tidak memiliki izin untuk menyimpan absensi manual.');

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'student_id' => ['required', 'exists:students,id'],
            'status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedClassroomIds = $this->getAllowedClassroomIds();
        if ($allowedClassroomIds !== null && ! in_array((int) $validated['classroom_id'], $allowedClassroomIds, true)) {
            abort(403, 'Anda tidak diizinkan mengubah absensi kelas ini.');
        }

        $activeYear = SchoolYear::active();
        $student = Student::findOrFail($validated['student_id']);
        $settings = AttendanceSetting::current();
        $nowTime = Carbon::now($settings->timezone ?: 'Asia/Jakarta')->format('H:i:s');

        $checkInTime = null;
        if (in_array($validated['status'], [AttendanceRecord::STATUS_HADIR, AttendanceRecord::STATUS_TERLAMBAT], true)) {
            $checkInTime = ! empty($validated['check_in_time']) ? $validated['check_in_time'] . ':00' : $nowTime;
        }

        $existing = AttendanceRecord::where('student_id', $student->id)
            ->where('attendance_date', $validated['attendance_date'])
            ->first();

        $oldValues = $existing?->toArray();

        $record = AttendanceRecord::updateOrCreate(
            [
                'student_id' => $student->id,
                'attendance_date' => $validated['attendance_date'],
            ],
            [
                'classroom_id' => $validated['classroom_id'],
                'school_year_id' => $activeYear?->id ?? Classroom::find($validated['classroom_id'])->school_year_id,
                'recorded_by' => Auth::id(),
                'check_in_time' => $checkInTime,
                'status' => $validated['status'],
                'method' => 'Manual',
                'notes' => $validated['notes'] ?? 'Input manual petugas',
            ]
        );

        AuditLogService::record(
            $existing ? 'attendance.manual_updated' : 'attendance.manual_created',
            "Input manual {$record->status} untuk {$student->full_name} tanggal {$validated['attendance_date']}",
            $record,
            $oldValues,
            $record->fresh()->toArray()
        );

        return back()->with('success', "Absensi {$student->full_name} ({$record->status}) berhasil disimpan.");
    }

    public function storeBulkManual(Request $request): RedirectResponse
    {
        abort_unless($this->canModifyAttendance(), 403);

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'records' => ['required', 'array'],
            'records.*.student_id' => ['required', 'exists:students,id'],
            'records.*.status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedClassroomIds = $this->getAllowedClassroomIds();
        if ($allowedClassroomIds !== null && ! in_array((int) $validated['classroom_id'], $allowedClassroomIds, true)) {
            abort(403);
        }

        $activeYear = SchoolYear::active();
        $settings = AttendanceSetting::current();
        $nowTime = Carbon::now($settings->timezone ?: 'Asia/Jakarta')->format('H:i:s');
        $count = 0;

        DB::transaction(function () use ($validated, $activeYear, $nowTime, &$count) {
            foreach ($validated['records'] as $item) {
                $status = $item['status'];
                $time = in_array($status, [AttendanceRecord::STATUS_HADIR, AttendanceRecord::STATUS_TERLAMBAT], true) ? $nowTime : null;

                $existing = AttendanceRecord::where('student_id', $item['student_id'])
                    ->where('attendance_date', $validated['attendance_date'])
                    ->first();

                if ($existing && $existing->method === 'QR' && $existing->status === $status) {
                    continue;
                }

                AttendanceRecord::updateOrCreate(
                    [
                        'student_id' => $item['student_id'],
                        'attendance_date' => $validated['attendance_date'],
                    ],
                    [
                        'classroom_id' => $validated['classroom_id'],
                        'school_year_id' => $activeYear?->id ?? Classroom::find($validated['classroom_id'])->school_year_id,
                        'recorded_by' => Auth::id(),
                        'check_in_time' => $existing?->check_in_time ?? $time,
                        'status' => $status,
                        'method' => $existing?->method ?? 'Manual',
                        'notes' => $item['notes'] ?? ($existing?->notes ?? 'Input manual kelas'),
                    ]
                );
                $count++;
            }
        });

        AuditLogService::record('attendance.bulk_manual', "Menyimpan {$count} absensi manual kelas ID {$validated['classroom_id']} tanggal {$validated['attendance_date']}");

        return back()->with('success', "Berhasil menyimpan {$count} data absensi peserta didik.");
    }

    public function history(Request $request): View
    {
        $allowedClassroomIds = $this->getAllowedClassroomIds();
        $activeYear = SchoolYear::active();
        $canEdit = $this->canModifyAttendance();

        $query = $this->buildHistoryQuery($request, $allowedClassroomIds);

        $records = $query->paginate(15)->withQueryString();

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('id', $allowedClassroomIds))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('attendance.history', compact('records', 'classrooms', 'canEdit'));
    }

    public function updateRecord(Request $request, AttendanceRecord $record): RedirectResponse
    {
        abort_unless($this->canModifyAttendance(), 403);

        $allowedClassroomIds = $this->getAllowedClassroomIds();
        if ($allowedClassroomIds !== null && ! in_array((int) $record->classroom_id, $allowedClassroomIds, true)) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'check_in_time' => ['nullable', 'string', 'max:8'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $oldValues = $record->toArray();

        $time = $record->check_in_time;
        if (! empty($validated['check_in_time'])) {
            $time = strlen($validated['check_in_time']) === 5 ? $validated['check_in_time'] . ':00' : $validated['check_in_time'];
        } elseif (! in_array($validated['status'], [AttendanceRecord::STATUS_HADIR, AttendanceRecord::STATUS_TERLAMBAT], true)) {
            $time = null;
        }

        $record->update([
            'status' => $validated['status'],
            'check_in_time' => $time,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => Auth::id(),
        ]);

        AuditLogService::record(
            'attendance.updated',
            "Mengubah status absensi {$record->student?->full_name} tanggal {$record->attendance_date->format('Y-m-d')} menjadi {$record->status}",
            $record,
            $oldValues,
            $record->fresh()->toArray()
        );

        return back()->with('success', 'Catatan absensi berhasil diperbarui.');
    }

    public function destroyRecord(AttendanceRecord $record): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isAdmin(), 403, 'Hanya Admin yang dapat menghapus riwayat absensi.');

        AuditLogService::record(
            'attendance.deleted',
            "Menghapus riwayat absensi {$record->student?->full_name} tanggal {$record->attendance_date->format('Y-m-d')}",
            $record,
            $record->toArray()
        );

        $record->delete();

        return back()->with('success', 'Catatan absensi berhasil dihapus.');
    }

    public function destroyAllHistory(): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isAdmin(), 403, 'Hanya Admin yang dapat menghapus seluruh riwayat absensi.');

        $count = AttendanceRecord::count();
        if ($count === 0) {
            return back()->with('error', 'Tidak ada riwayat absensi untuk dihapus.');
        }

        DB::transaction(function () {
            AttendanceRecord::query()->delete();
        });

        AuditLogService::record('attendance.deleted_all', "Menghapus seluruh riwayat absensi ({$count} catatan).");

        return back()->with('success', "Seluruh riwayat absensi ({$count} catatan) berhasil dihapus.");
    }

    public function exportHistoryExcel(Request $request): StreamedResponse
    {
        $allowedClassroomIds = $this->getAllowedClassroomIds();
        $school = SchoolSetting::current();
        $records = $this->buildHistoryQuery($request, $allowedClassroomIds)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Absensi');

        $sheet->setCellValue('A1', $school->school_name);
        $sheet->setCellValue('A2', 'RIWAYAT ABSENSI DIGITAL PESERTA DIDIK');
        $sheet->mergeCells('A1:I1');
        $sheet->mergeCells('A2:I2');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        $headers = ['No', 'Nama Siswa', 'NIS', 'Kelas', 'Tanggal', 'Jam Masuk', 'Status', 'Metode', 'Keterangan', 'Petugas'];
        foreach ($headers as $idx => $h) {
            $cell = $sheet->getCell([$idx + 1, 4]);
            $cell->setValue($h);
            $cell->getStyle()->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('087F5B');
        }

        $row = 5;
        foreach ($records as $i => $rec) {
            $sheet->fromArray([
                $i + 1,
                $rec->student?->full_name ?? '-',
                $rec->student?->nis ?? '-',
                $rec->classroom?->name ?? '-',
                $rec->attendance_date?->format('d-m-Y') ?? '-',
                $rec->check_in_time ? substr($rec->check_in_time, 0, 5) : '-',
                $rec->status,
                $rec->method,
                $rec->notes ?? '-',
                $rec->recorder?->name ?? 'Sistem QR',
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'riwayat-absensi-mis-darussalam.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function reports(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('attendance.reports', $data);
    }

    public function exportReportPdf(Request $request): Response
    {
        $data = $this->buildReportData($request);
        $data['isPdf'] = true;

        $pdf = Pdf::loadView('attendance.report-pdf', $data)->setPaper('a4', 'landscape');
        $filename = 'laporan-absensi-' . $data['reportType'] . '-' . now('Asia/Jakarta')->format('Ymd') . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportReportExcel(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);
        $school = $data['school'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekapitulasi Absensi');

        $sheet->setCellValue('A1', $school->foundation_name);
        $sheet->setCellValue('A2', $school->school_name . ' - ' . $school->madrasah_level);
        $sheet->setCellValue('A3', $school->address);
        $sheet->setCellValue('A4', "LAPORAN REKAPITULASI ABSENSI ({$data['reportTypeLabel']}) | Periode: {$data['startDate']} s/d {$data['endDate']} | Hari Efektif: {$data['effectiveDays']} hari");

        foreach (range(1, 4) as $r) {
            $sheet->mergeCells("A{$r}:K{$r}");
            $sheet->getStyle("A{$r}")->getFont()->setBold($r <= 2 || $r === 4);
        }

        $headers = ['No', 'NIS', 'Nama Peserta Didik', 'Kelas', 'Hari Efektif', 'Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpa', 'Persentase (%)'];
        foreach ($headers as $idx => $h) {
            $cell = $sheet->getCell([$idx + 1, 6]);
            $cell->setValue($h);
            $cell->getStyle()->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17365D');
            $cell->getStyle()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $row = 7;
        foreach ($data['studentSummaries'] as $idx => $item) {
            $sheet->fromArray([
                $idx + 1,
                $item['student']->nis,
                $item['student']->full_name,
                $item['classroom']?->name ?? '-',
                $data['effectiveDays'],
                $item['hadir'],
                $item['terlambat'],
                $item['sakit'],
                $item['izin'],
                $item['alpa'],
                $item['percentage'] . '%',
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'rekap-absensi-mis-darussalam.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildHistoryQuery(Request $request, ?array $allowedClassroomIds)
    {
        $date = $request->input('date');
        $month = $request->input('month');
        $year = $request->input('year');
        $classroomId = $request->input('classroom_id');
        $status = $request->input('status');
        $method = $request->input('method');
        $search = trim((string) $request->input('search', ''));

        return AttendanceRecord::with(['student', 'classroom', 'recorder'])
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('classroom_id', $allowedClassroomIds))
            ->when($date, fn ($q) => $q->whereDate('attendance_date', $date))
            ->when($month, fn ($q) => $q->whereMonth('attendance_date', $month))
            ->when($year, fn ($q) => $q->whereYear('attendance_date', $year))
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($method, fn ($q) => $q->where('method', $method))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%"));
            })
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_time')
            ->orderByDesc('id');
    }

    private function buildReportData(Request $request): array
    {
        $school = SchoolSetting::current();
        $activeYear = SchoolYear::active();
        $settings = AttendanceSetting::current();
        $now = Carbon::now($settings->timezone ?: 'Asia/Jakarta');
        $allowedClassroomIds = $this->getAllowedClassroomIds();

        $reportType = $request->input('report_type', 'monthly');
        $classroomId = $request->input('classroom_id');
        $studentId = $request->input('student_id');

        [$defaultStart, $defaultEnd] = match ($reportType) {
            'daily' => [$now->toDateString(), $now->toDateString()],
            'weekly' => [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString()],
            'semester' => [
                $activeYear?->start_date?->toDateString() ?? $now->copy()->startOfYear()->toDateString(),
                $activeYear?->end_date?->toDateString() ?? $now->toDateString(),
            ],
            default => [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()],
        };

        $startDate = $request->input('start_date', $defaultStart);
        $endDate = $request->input('end_date', $defaultEnd);

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        if ($allowedClassroomIds !== null && $classroomId && ! in_array((int) $classroomId, $allowedClassroomIds, true)) {
            abort(403);
        }

        // Compute effective school days (exclude Sundays and active holidays)
        $holidays = Holiday::whereBetween('holiday_date', [$startDate, $endDate])
            ->where('is_active', true)
            ->pluck('holiday_date')
            ->map(fn ($d) => $d->toDateString())
            ->toArray();

        $effectiveDays = 0;
        $period = CarbonPeriod::create($startDate, $endDate);
        foreach ($period as $day) {
            if ($day->isSunday() || in_array($day->toDateString(), $holidays, true)) {
                continue;
            }
            if ($day->lte($now)) {
                $effectiveDays++;
            }
        }
        $effectiveDays = max(1, $effectiveDays);

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('id', $allowedClassroomIds))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $students = Student::with(['activeClassAssignment.classroom'])
            ->where('is_active', true)
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->whereIn('classroom_id', $allowedClassroomIds)))
            ->when($classroomId, fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->where('classroom_id', $classroomId)))
            ->when($reportType === 'per_student' && $studentId, fn ($q) => $q->where('id', $studentId))
            ->orderBy('full_name')
            ->get();

        $records = AttendanceRecord::whereBetween('attendance_date', [$startDate, $endDate])
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('classroom_id', $allowedClassroomIds))
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($reportType === 'per_student' && $studentId, fn ($q) => $q->where('student_id', $studentId))
            ->get();

        $recordsByStudent = $records->groupBy('student_id');

        $totals = ['hadir' => 0, 'terlambat' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
        $studentSummaries = [];

        foreach ($students as $student) {
            $sRecords = $recordsByStudent->get($student->id, collect());
            $hadir = $sRecords->where('status', AttendanceRecord::STATUS_HADIR)->count();
            $terlambat = $sRecords->where('status', AttendanceRecord::STATUS_TERLAMBAT)->count();
            $sakit = $sRecords->where('status', AttendanceRecord::STATUS_SAKIT)->count();
            $izin = $sRecords->where('status', AttendanceRecord::STATUS_IZIN)->count();
            $alpa = $sRecords->where('status', AttendanceRecord::STATUS_ALPA)->count();

            $presentTotal = $hadir + $terlambat;
            $percentage = $effectiveDays > 0 ? min(100, round(($presentTotal / $effectiveDays) * 100, 1)) : 0;

            $totals['hadir'] += $hadir;
            $totals['terlambat'] += $terlambat;
            $totals['sakit'] += $sakit;
            $totals['izin'] += $izin;
            $totals['alpa'] += $alpa;

            $studentSummaries[] = [
                'student' => $student,
                'classroom' => $student->activeClassAssignment?->classroom,
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'percentage' => $percentage,
            ];
        }

        // Per-class summary
        $classSummaries = $classrooms->map(function (Classroom $classroom) use ($records, $effectiveDays) {
            $cRecords = $records->where('classroom_id', $classroom->id);
            $studentCount = StudentClassAssignment::where('classroom_id', $classroom->id)->where('is_active', true)->count();
            $hadir = $cRecords->where('status', AttendanceRecord::STATUS_HADIR)->count();
            $terlambat = $cRecords->where('status', AttendanceRecord::STATUS_TERLAMBAT)->count();
            $sakit = $cRecords->where('status', AttendanceRecord::STATUS_SAKIT)->count();
            $izin = $cRecords->where('status', AttendanceRecord::STATUS_IZIN)->count();
            $alpa = $cRecords->where('status', AttendanceRecord::STATUS_ALPA)->count();
            $expected = max(1, $studentCount * $effectiveDays);
            $percentage = min(100, round((($hadir + $terlambat) / $expected) * 100, 1));

            return [
                'classroom' => $classroom,
                'student_count' => $studentCount,
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'percentage' => $percentage,
            ];
        });

        $overallExpected = max(1, count($students) * $effectiveDays);
        $overallPercentage = min(100, round((($totals['hadir'] + $totals['terlambat']) / $overallExpected) * 100, 1));

        $reportLabels = [
            'daily' => 'Rekap Harian',
            'weekly' => 'Rekap Mingguan',
            'monthly' => 'Rekap Bulanan',
            'semester' => 'Rekap Semester',
            'per_class' => 'Rekap Per Kelas',
            'per_student' => 'Rekap Per Siswa',
            'school_wide' => 'Rekap Keseluruhan Madrasah',
        ];

        $allStudents = Student::where('is_active', true)->orderBy('full_name')->get(['id', 'nis', 'full_name']);

        return [
            'school' => $school,
            'activeYear' => $activeYear,
            'reportType' => $reportType,
            'reportTypeLabel' => $reportLabels[$reportType] ?? 'Rekap Absensi',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'effectiveDays' => $effectiveDays,
            'classroomId' => $classroomId,
            'studentId' => $studentId,
            'classrooms' => $classrooms,
            'allStudents' => $allStudents,
            'studentSummaries' => $studentSummaries,
            'classSummaries' => $classSummaries,
            'totals' => $totals,
            'overallPercentage' => $overallPercentage,
        ];
    }
}
