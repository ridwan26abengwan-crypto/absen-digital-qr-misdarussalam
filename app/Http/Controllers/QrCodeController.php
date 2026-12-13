<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\AuditLogService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService)
    {
    }

    public function index(Request $request): View
    {
        $activeYear = SchoolYear::active();
        $classroomId = $request->input('classroom_id');
        $search = trim((string) $request->input('search', ''));

        $students = Student::with(['activeClassAssignment.classroom', 'activeQrCode'])
            ->where('is_active', true)
            ->when($classroomId, fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->where('classroom_id', $classroomId)))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('full_name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%");
            }))
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();

        $students->getCollection()->transform(function (Student $student) {
            $student->qr_svg = $student->activeQrCode
                ? $this->qrCodeService->renderSvg($student->activeQrCode->token, 4)
                : null;
            return $student;
        });

        $classrooms = Classroom::when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $allStudentsForSelect = Student::with('activeClassAssignment.classroom')
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();

        $school = SchoolSetting::current();

        return view('qrcodes.index', compact(
            'students',
            'classrooms',
            'allStudentsForSelect',
            'classroomId',
            'search',
            'school'
        ));
    }

    public function generateSingle(Request $request): RedirectResponse
    {
        $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'regenerate' => ['nullable', 'boolean'],
        ]);

        $student = Student::findOrFail($request->input('student_id'));
        $regenerate = $request->boolean('regenerate', true);

        $this->qrCodeService->issueForStudent($student, $regenerate, Auth::id());

        $msg = $regenerate
            ? "QR Code baru untuk {$student->full_name} berhasil dibuat (QR lama telah dinonaktifkan)."
            : "QR Code untuk {$student->full_name} berhasil diterbitkan.";

        return back()->with('success', $msg);
    }

    public function generateBulk(Request $request): RedirectResponse
    {
        $request->validate([
            'classroom_id' => ['nullable', 'exists:classrooms,id'],
            'mode' => ['nullable', 'in:missing,regenerate_all'],
        ]);

        $classroomId = $request->input('classroom_id');
        $regenerateAll = $request->input('mode') === 'regenerate_all';

        $students = Student::where('is_active', true)
            ->when($classroomId, fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->where('classroom_id', $classroomId)))
            ->get();

        $count = 0;
        foreach ($students as $student) {
            if ($regenerateAll || ! $student->activeQrCode()->exists()) {
                $this->qrCodeService->issueForStudent($student, $regenerateAll, Auth::id());
                $count++;
            }
        }

        AuditLogService::record('qr.bulk_generated', "Generate QR massal ({$count} siswa, mode: " . ($regenerateAll ? 'regenerasi semua' : 'siswa belum punya QR') . ')');

        return back()->with('success', "Berhasil memproses QR Code untuk {$count} peserta didik.");
    }

    public function downloadPng(Student $student): Response
    {
        $qr = $student->activeQrCode ?? $this->qrCodeService->issueForStudent($student, false, Auth::id());
        $png = $this->qrCodeService->renderPngBinary($qr->token, 12);
        $filename = 'qr-' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $student->nis . '-' . $student->full_name) . '.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function printCards(Request $request): View|Response
    {
        $school = SchoolSetting::current();
        $scope = $request->input('scope', 'all'); // single | class | all
        $studentId = $request->input('student_id');
        $classroomId = $request->input('classroom_id');
        $cardSize = $request->input('size', 'ktp'); // ktp (85.6x54mm) | portrait (54x85.6mm) | medium (95x60mm)
        $format = $request->input('format', 'html'); // html | pdf

        $students = Student::with(['activeClassAssignment.classroom', 'activeQrCode'])
            ->where('is_active', true)
            ->when($scope === 'single' && $studentId, fn ($q) => $q->where('id', $studentId))
            ->when($scope === 'class' && $classroomId, fn ($q) => $q->whereHas('activeClassAssignment', fn ($aq) => $aq->where('classroom_id', $classroomId)))
            ->orderBy('full_name')
            ->get();

        foreach ($students as $student) {
            $qr = $student->activeQrCode ?? $this->qrCodeService->issueForStudent($student, false, Auth::id());
            $student->qr_png_base64 = $this->qrCodeService->renderPngBase64($qr->token, 8);
            $student->qr_svg = $this->qrCodeService->renderSvg($qr->token, 5);
        }

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('qrcodes.cards-pdf', compact('students', 'school', 'cardSize'))
                ->setPaper('a4', 'portrait');

            return $pdf->stream('kartu-absensi-qr-mis-darussalam.pdf');
        }

        $classrooms = Classroom::orderBy('grade_level')->orderBy('name')->get();

        return view('qrcodes.cards-print', compact('students', 'school', 'cardSize', 'scope', 'studentId', 'classroomId', 'classrooms'));
    }
}
