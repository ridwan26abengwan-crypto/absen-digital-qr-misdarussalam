<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentClassAssignment;
use App\Services\AuditLogService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user()->load('role', 'teacher');
        $activeYear = SchoolYear::active();

        $allowedClassroomIds = null;
        if ($user->isGuru()) {
            $allowedClassroomIds = $user->teacher
                ? Classroom::where('homeroom_teacher_id', $user->teacher->id)
                    ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                    ->pluck('id')
                    ->toArray()
                : [];
        }

        $search = trim((string) $request->input('search', ''));
        $classroomId = $request->input('classroom_id');
        $statusFilter = $request->input('status');

        $studentsQuery = Student::with(['activeClassAssignment.classroom', 'activeQrCode'])
            ->when($allowedClassroomIds !== null, function ($q) use ($allowedClassroomIds) {
                $q->whereHas('activeClassAssignment', fn ($aq) => $aq->whereIn('classroom_id', $allowedClassroomIds));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('parent_name', 'like', "%{$search}%");
                });
            })
            ->when($classroomId, function ($q) use ($classroomId) {
                $q->whereHas('activeClassAssignment', fn ($aq) => $aq->where('classroom_id', $classroomId));
            })
            ->when($statusFilter !== null && $statusFilter !== '', function ($q) use ($statusFilter) {
                $q->where('is_active', $statusFilter === '1');
            })
            ->orderBy('full_name');

        $students = $studentsQuery->paginate(12)->withQueryString();

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->when($allowedClassroomIds !== null, fn ($q) => $q->whereIn('id', $allowedClassroomIds))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('students.index', compact('students', 'classrooms', 'activeYear', 'search', 'classroomId', 'statusFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:40', 'unique:students,nis'],
            'nisn' => ['nullable', 'string', 'max:40', 'unique:students,nisn'],
            'full_name' => ['required', 'string', 'max:120'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nis.unique' => 'NIS sudah terdaftar pada peserta didik lain.',
            'nisn.unique' => 'NISN sudah terdaftar pada peserta didik lain.',
        ]);

        $activeYear = SchoolYear::active();
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('students', 'public');
        }

        $student = DB::transaction(function () use ($validated, $activeYear, $photoPath, $request) {
            $student = Student::create([
                'nis' => trim($validated['nis']),
                'nisn' => ! empty($validated['nisn']) ? trim($validated['nisn']) : null,
                'full_name' => trim($validated['full_name']),
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'] ?? null,
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'photo_path' => $photoPath,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($activeYear) {
                StudentClassAssignment::create([
                    'student_id' => $student->id,
                    'classroom_id' => $validated['classroom_id'],
                    'school_year_id' => $activeYear->id,
                    'is_active' => true,
                    'assigned_at' => now(),
                ]);
            }

            $this->qrCodeService->issueForStudent($student, false, Auth::id());

            return $student;
        });

        AuditLogService::record(
            'student.created',
            "Menambahkan peserta didik {$student->full_name} (NIS: {$student->nis})",
            $student,
            null,
            $student->toArray()
        );

        return redirect()->route('students.index')->with('success', "Peserta didik {$student->full_name} berhasil ditambahkan beserta QR Code unik.");
    }

    public function show(Student $student): View
    {
        $user = Auth::user()->load('teacher');
        if ($user->isGuru()) {
            $allowed = $student->activeClassAssignment?->classroom?->homeroom_teacher_id === $user->teacher?->id;
            abort_unless($allowed, 403);
        }

        $student->load([
            'activeClassAssignment.classroom.homeroomTeacher',
            'activeClassAssignment.schoolYear',
            'activeQrCode',
            'attendanceRecords' => fn ($q) => $q->with('classroom')->orderByDesc('attendance_date')->limit(30),
        ]);

        $qrSvg = $student->activeQrCode ? $this->qrCodeService->renderSvg($student->activeQrCode->token, 5) : null;

        return view('students.show', compact('student', 'qrSvg'));
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:40', Rule::unique('students', 'nis')->ignore($student->id)],
            'nisn' => ['nullable', 'string', 'max:40', Rule::unique('students', 'nisn')->ignore($student->id)],
            'full_name' => ['required', 'string', 'max:120'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldValues = $student->toArray();
        $photoPath = $student->photo_path;

        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('students', 'public');
        }

        $activeYear = SchoolYear::active();

        DB::transaction(function () use ($student, $validated, $photoPath, $activeYear, $request) {
            $student->update([
                'nis' => trim($validated['nis']),
                'nisn' => ! empty($validated['nisn']) ? trim($validated['nisn']) : null,
                'full_name' => trim($validated['full_name']),
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'address' => $validated['address'] ?? null,
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'photo_path' => $photoPath,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($activeYear) {
                StudentClassAssignment::updateOrCreate(
                    ['student_id' => $student->id, 'school_year_id' => $activeYear->id],
                    ['classroom_id' => $validated['classroom_id'], 'is_active' => true, 'assigned_at' => now()]
                );
            }
        });

        AuditLogService::record(
            'student.updated',
            "Memperbarui data peserta didik {$student->full_name} (NIS: {$student->nis})",
            $student,
            $oldValues,
            $student->fresh()->toArray()
        );

        return redirect()->route('students.index')->with('success', "Data peserta didik {$student->full_name} berhasil diperbarui.");
    }

    public function destroy(Student $student): RedirectResponse
    {
        $name = $student->full_name;
        $nis = $student->nis;

        AuditLogService::record('student.deleted', "Menghapus peserta didik {$name} (NIS: {$nis})", $student, $student->toArray());

        $student->delete();

        return redirect()->route('students.index')->with('success', "Peserta didik {$name} berhasil dihapus.");
    }

    public function destroyAll(): RedirectResponse
    {
        $count = Student::count();

        if ($count === 0) {
            return redirect()->route('students.index')->with('error', 'Tidak ada data peserta didik untuk dihapus.');
        }

        DB::transaction(function () {
            \App\Models\QrCode::where('is_active', true)->update([
                'is_active' => false,
                'revoked_at' => now(),
            ]);
            StudentClassAssignment::where('is_active', true)->update(['is_active' => false]);
            Student::query()->delete();
        });

        AuditLogService::record('student.deleted_all', "Menghapus seluruh data peserta didik ({$count} siswa).");

        return redirect()->route('students.index')->with('success', "Seluruh data peserta didik ({$count} siswa) berhasil dihapus.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Siswa');

        $headers = ['NIS', 'NISN', 'NAMA_LENGKAP', 'JK_L_P', 'TEMPAT_LAHIR', 'TANGGAL_LAHIR_YYYY_MM_DD', 'ALAMAT', 'NAMA_ORANG_TUA', 'TELEPON_ORANG_TUA', 'NAMA_KELAS'];
        foreach ($headers as $colIdx => $header) {
            $cell = $sheet->getCell([$colIdx + 1, 1]);
            $cell->setValue($header);
        }

        $sample = ['20260701', '0151000701', 'Ahmad Zaki Mubarrak', 'L', 'Subang', '2016-05-14', 'Desa Pinangsari Kec. Ciasem', 'Bapak Ridwan', '081234567890', 'Kelas I'];
        foreach ($sample as $colIdx => $val) {
            $sheet->getCell([$colIdx + 1, 2])->setValue($val);
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-import-siswa-mis-darussalam.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $activeYear = SchoolYear::active();
        if (! $activeYear) {
            return back()->with('error', 'Tahun pelajaran aktif belum diatur.');
        }

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        $imported = 0;
        $skipped = 0;
        $classrooms = Classroom::where('school_year_id', $activeYear->id)->get()->keyBy(fn ($c) => strtolower(trim($c->name)));

        DB::transaction(function () use ($rows, $activeYear, $classrooms, &$imported, &$skipped) {
            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue; // Skip header
                }

                $nis = trim((string) ($row[0] ?? ''));
                $nisn = trim((string) ($row[1] ?? ''));
                $fullName = trim((string) ($row[2] ?? ''));

                if ($nis === '' || $fullName === '') {
                    continue;
                }

                if (Student::where('nis', $nis)->exists() || ($nisn !== '' && Student::where('nisn', $nisn)->exists())) {
                    $skipped++;
                    continue;
                }

                $genderRaw = strtoupper(trim((string) ($row[3] ?? 'L')));
                $gender = in_array($genderRaw, ['L', 'P'], true) ? $genderRaw : 'L';
                $className = strtolower(trim((string) ($row[9] ?? '')));
                $classroom = $classrooms->get($className) ?? $classrooms->first();

                $student = Student::create([
                    'nis' => $nis,
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'full_name' => $fullName,
                    'gender' => $gender,
                    'birth_place' => trim((string) ($row[4] ?? '')) ?: null,
                    'birth_date' => ! empty($row[5]) ? date('Y-m-d', strtotime((string) $row[5])) : null,
                    'address' => trim((string) ($row[6] ?? '')) ?: null,
                    'parent_name' => trim((string) ($row[7] ?? '')) ?: null,
                    'parent_phone' => trim((string) ($row[8] ?? '')) ?: null,
                    'is_active' => true,
                ]);

                if ($classroom) {
                    StudentClassAssignment::create([
                        'student_id' => $student->id,
                        'classroom_id' => $classroom->id,
                        'school_year_id' => $activeYear->id,
                        'is_active' => true,
                        'assigned_at' => now(),
                    ]);
                }

                $this->qrCodeService->issueForStudent($student, false, Auth::id());
                $imported++;
            }
        });

        AuditLogService::record('student.imported', "Import Excel siswa: {$imported} berhasil, {$skipped} dilewati (duplikat NIS/NISN).");

        return back()->with('success', "Import selesai: {$imported} peserta didik ditambahkan, {$skipped} dilewati karena duplikat.");
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $school = SchoolSetting::current();
        $activeYear = SchoolYear::active();

        $students = Student::with(['activeClassAssignment.classroom'])
            ->when($request->input('classroom_id'), fn ($q, $cid) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->where('classroom_id', $cid)))
            ->orderBy('full_name')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Peserta Didik');

        $sheet->setCellValue('A1', $school->school_name);
        $sheet->setCellValue('A2', 'DATA PESERTA DIDIK - TAHUN PELAJARAN ' . ($activeYear?->label ?? '-'));
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        $headers = ['No', 'NIS', 'NISN', 'Nama Lengkap', 'L/P', 'Kelas', 'Tempat/Tgl Lahir', 'Orang Tua/Wali', 'No. Telepon', 'Status'];
        foreach ($headers as $idx => $h) {
            $cell = $sheet->getCell([$idx + 1, 4]);
            $cell->setValue($h);
            $cell->getStyle()->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17365D');
            $cell->getStyle()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $rowNum = 5;
        foreach ($students as $i => $student) {
            $ttl = trim(($student->birth_place ?? '') . ($student->birth_date ? ', ' . $student->birth_date->format('d-m-Y') : ''));
            $sheet->fromArray([
                $i + 1,
                $student->nis,
                $student->nisn ?? '-',
                $student->full_name,
                $student->gender,
                $student->activeClassAssignment?->classroom?->name ?? '-',
                $ttl !== '' ? $ttl : '-',
                $student->parent_name ?? '-',
                $student->parent_phone ?? '-',
                $student->is_active ? 'Aktif' : 'Nonaktif',
            ], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'data-peserta-didik-mis-darussalam.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
