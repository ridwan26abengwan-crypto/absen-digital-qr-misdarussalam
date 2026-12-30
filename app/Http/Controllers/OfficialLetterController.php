<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\OfficialLetter;
use App\Models\Role;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OfficialLetterController extends Controller
{
    private function generateOfficialNumber(Carbon $date, string $category = 'sp_1'): string
    {
        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $seq = str_pad((string) (OfficialLetter::count() + 1), 3, '0', STR_PAD_LEFT);
        $code = OfficialLetter::CATEGORY_CODES[$category] ?? 'SR';

        return "{$seq}/MI-DRS/{$code}/" . ($romanMonths[$date->month] ?? 'XII') . '/' . $date->year;
    }

    public function index(): View
    {
        $user = Auth::user()->load('role', 'teacher');
        $school = SchoolSetting::current();
        $activeYear = SchoolYear::active();
        $now = Carbon::now('Asia/Jakarta');
        $defaultNumber = $this->generateOfficialNumber($now, 'sp_1');

        $letters = OfficialLetter::with(['creator', 'forwarder', 'targetUser', 'student.activeClassAssignment.classroom.homeroomTeacher', 'teacher.user'])
            ->when($user->isGuru(), fn ($q) => $q->where('status', OfficialLetter::STATUS_SENT_TO_TEACHER)->where('target_user_id', $user->id))
            ->orderByDesc('id')
            ->paginate(12);

        $teachers = Teacher::with('user')->where('is_active', true)->orderBy('full_name')->get();
        $guruUsers = User::whereHas('role', fn ($q) => $q->where('name', Role::GURU))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $students = Student::with('activeClassAssignment.classroom.homeroomTeacher')->where('is_active', true)->orderBy('full_name')->get();

        $templates = $this->buildDefaultTemplates($school, $activeYear, $now);

        $numberByCategory = [];
        foreach (array_keys(OfficialLetter::CATEGORIES) as $cat) {
            $numberByCategory[$cat] = $this->generateOfficialNumber($now, $cat);
        }

        return view('official-letters.index', compact(
            'user',
            'school',
            'now',
            'defaultNumber',
            'numberByCategory',
            'letters',
            'teachers',
            'guruUsers',
            'students',
            'templates'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isKepalaMadrasah(), 403, 'Hanya Kepala Madrasah yang dapat membuat surat resmi ini.');

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(OfficialLetter::CATEGORIES))],
            'letter_number' => ['required', 'string', 'max:80'],
            'subject' => ['required', 'string', 'max:180'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'recipient_position' => ['nullable', 'string', 'max:150'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'student_id' => ['nullable', 'exists:students,id'],
            'event_date' => ['nullable', 'date'],
            'event_end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'event_time' => ['nullable', 'string', 'max:40'],
            'event_location' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:6000'],
        ]);

        $targetUserId = null;
        if (! empty($validated['teacher_id'])) {
            $teacher = Teacher::find($validated['teacher_id']);
            $targetUserId = $teacher?->user_id;
        }

        $letter = OfficialLetter::create([
            'created_by' => $user->id,
            'target_user_id' => $targetUserId,
            'teacher_id' => $validated['teacher_id'] ?? null,
            'student_id' => $validated['student_id'] ?? null,
            'category' => $validated['category'],
            'letter_number' => trim($validated['letter_number']),
            'subject' => trim($validated['subject']),
            'recipient_name' => trim($validated['recipient_name']),
            'recipient_position' => ! empty($validated['recipient_position']) ? trim($validated['recipient_position']) : null,
            'event_date' => $validated['event_date'] ?? null,
            'event_end_date' => $validated['event_end_date'] ?? null,
            'event_time' => $validated['event_time'] ?? null,
            'event_location' => $validated['event_location'] ?? null,
            'body' => trim($validated['body']),
            'status' => OfficialLetter::STATUS_SENT_TO_ADMIN,
        ]);

        AppNotification::create([
            'user_id' => null,
            'title' => 'Surat Resmi Baru dari Kepala Madrasah',
            'message' => "{$letter->category_label} ({$letter->letter_number}) untuk {$letter->recipient_name} telah dikirim ke Admin.",
            'type' => 'info',
        ]);

        AuditLogService::record(
            'official_letter.created',
            "Kepala Madrasah membuat {$letter->category_label} ({$letter->letter_number}) dan mengirim ke Admin.",
            $letter
        );

        return redirect()->route('officialLetters.index')->with('success', "{$letter->category_label} berhasil dibuat dan dikirim ke panel Admin.");
    }

    public function forwardToTeacher(Request $request, OfficialLetter $officialLetter): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isAdmin(), 403, 'Hanya Admin yang dapat meneruskan surat ke akun Guru.');

        $validated = $request->validate([
            'target_user_id' => ['required', 'exists:users,id'],
        ], [
            'target_user_id.required' => 'Pilih akun Guru penerima surat.',
        ]);

        $targetUser = User::findOrFail($validated['target_user_id']);

        $officialLetter->update([
            'target_user_id' => $targetUser->id,
            'forwarded_by' => $user->id,
            'forwarded_at' => now(),
            'status' => OfficialLetter::STATUS_SENT_TO_TEACHER,
        ]);

        AppNotification::create([
            'user_id' => $targetUser->id,
            'title' => 'Surat Resmi Baru untuk Anda',
            'message' => "Admin meneruskan {$officialLetter->category_label} ({$officialLetter->letter_number}) dari Kepala Madrasah.",
            'type' => 'info',
        ]);

        AuditLogService::record(
            'official_letter.forwarded',
            "Admin meneruskan surat #{$officialLetter->id} ({$officialLetter->letter_number}) ke akun Guru {$targetUser->name}.",
            $officialLetter
        );

        return back()->with('success', "Surat {$officialLetter->letter_number} berhasil dikirim ke akun Guru {$targetUser->name}.");
    }

    public function show(OfficialLetter $officialLetter, Request $request): View|Response
    {
        $user = Auth::user();
        if ($user->isGuru()) {
            abort_unless(
                $officialLetter->status === OfficialLetter::STATUS_SENT_TO_TEACHER && (int) $officialLetter->target_user_id === (int) $user->id,
                403,
                'Anda tidak memiliki akses ke surat ini.'
            );
        } elseif (! $user->hasRole(['admin', 'kepala_madrasah'])) {
            abort(403);
        }

        $officialLetter->load(['creator', 'teacher', 'student.activeClassAssignment.classroom.homeroomTeacher']);
        $school = SchoolSetting::current();
        $activeYear = SchoolYear::active();
        $printedAt = $officialLetter->created_at?->timezone('Asia/Jakarta') ?? Carbon::now('Asia/Jakarta');

        $data = [
            'letter' => $officialLetter,
            'school' => $school,
            'activeYear' => $activeYear,
            'printedAt' => $printedAt,
        ];

        if ($request->query('format') === 'pdf') {
            $pdf = Pdf::loadView('official-letters.pdf', $data)->setPaper('a4', 'portrait');
            $safeNum = preg_replace('/[^a-zA-Z0-9_-]/', '_', $officialLetter->letter_number);

            return $pdf->stream("surat-resmi-{$safeNum}.pdf");
        }

        return view('official-letters.print', $data);
    }

    private function buildDefaultTemplates(SchoolSetting $school, ?SchoolYear $activeYear, Carbon $now): array
    {
        $tp = $activeYear?->name ?? '2026/2027';
        $sem = $activeYear?->semester ?? 'Ganjil';

        return [
            'sp_1' => [
                'subject' => 'Surat Peringatan Pertama (SP-1)',
                'recipient_position' => 'Guru Kelas / Tenaga Kependidikan',
                'body' => "Sehubungan dengan hasil pemantauan dan pembinaan yang dilakukan oleh Kepala Madrasah terhadap pelaksanaan tugas dan kewajiban guru serta tenaga kependidikan di MI Darussalam, bersama ini kami sampaikan bahwa yang bersangkutan telah melakukan pelanggaran terhadap tata tertib dan kewajiban kerja madrasah, berupa:\n1. [Uraian pelanggaran 1, misalnya: tidak hadir tanpa keterangan pada tanggal ___].\n2. [Uraian pelanggaran 2, misalnya: terlambat hadir sebanyak ___ kali pada bulan ___].\n3. [Uraian pelanggaran 3, bila ada].\n\nPerbuatan tersebut bertentangan dengan Tata Tertib Guru dan Tenaga Kependidikan MI Darussalam serta mengganggu kelancaran kegiatan belajar mengajar di madrasah.\n\nSehubungan dengan hal tersebut, kami memberikan Surat Peringatan Pertama (SP-1) kepada Saudara dengan ketentuan sebagai berikut:\n1. Surat peringatan ini berlaku selama 3 (tiga) bulan, terhitung sejak tanggal surat ini dikeluarkan.\n2. Saudara diminta memperbaiki sikap dan kinerja serta tidak mengulangi pelanggaran yang sama maupun pelanggaran lainnya.\n3. Apabila dalam masa berlaku surat ini Saudara kembali melakukan pelanggaran, madrasah akan memberikan Surat Peringatan Kedua (SP-2) dan sanksi yang lebih berat sesuai ketentuan yang berlaku.",
            ],
            'sp_2' => [
                'subject' => 'Surat Peringatan Kedua (SP-2)',
                'recipient_position' => 'Guru Kelas / Tenaga Kependidikan',
                'body' => "Sehubungan dengan Surat Peringatan Pertama (SP-1) Nomor [nomor SP-1] tanggal [tanggal SP-1] yang telah kami berikan, serta hasil pemantauan dan pembinaan Kepala Madrasah terhadap pelaksanaan tugas dan kewajiban guru serta tenaga kependidikan di MI Darussalam, bersama ini kami sampaikan bahwa yang bersangkutan tidak melakukan perbaikan sebagaimana diminta dalam SP-1 dan kembali melakukan pelanggaran terhadap tata tertib dan kewajiban kerja madrasah, berupa:\n1. [Uraian pelanggaran 1, misalnya: tidak hadir tanpa keterangan pada tanggal ___].\n2. [Uraian pelanggaran 2, misalnya: terlambat hadir sebanyak ___ kali pada bulan ___].\n3. [Uraian pelanggaran 3, bila ada].\n\nPelanggaran tersebut dilakukan pada masa berlaku SP-1, bertentangan dengan Tata Tertib Guru dan Tenaga Kependidikan MI Darussalam serta mengganggu kelancaran kegiatan belajar mengajar di madrasah.\n\nSehubungan dengan hal tersebut, kami memberikan Surat Peringatan Kedua (SP-2) kepada Saudara dengan ketentuan sebagai berikut:\n1. Surat peringatan ini berlaku selama 3 (tiga) bulan, terhitung sejak tanggal surat ini dikeluarkan, dan menggantikan masa berlaku SP-1.\n2. Saudara diminta menghadap Kepala Madrasah paling lambat [tanggal/hari] untuk pembinaan dan membuat surat pernyataan untuk memperbaiki sikap dan kinerja.\n3. Apabila dalam masa berlaku surat ini Saudara kembali melakukan pelanggaran, madrasah akan memberikan Surat Peringatan Ketiga (SP-3) dan sanksi yang lebih berat sesuai ketentuan yang berlaku, termasuk pemutusan hubungan kerja.",
            ],
            'sp_3' => [
                'subject' => 'Surat Peringatan Ketiga dan Terakhir (SP-3)',
                'recipient_position' => 'Guru Kelas / Tenaga Kependidikan',
                'body' => "Sehubungan dengan Surat Peringatan Pertama (SP-1) Nomor [nomor SP-1] tanggal [tanggal SP-1] dan Surat Peringatan Kedua (SP-2) Nomor [nomor SP-2] tanggal [tanggal SP-2] yang telah kami berikan, serta hasil pemantauan dan pembinaan Kepala Madrasah terhadap pelaksanaan tugas dan kewajiban guru serta tenaga kependidikan di MI Darussalam, bersama ini kami sampaikan bahwa yang bersangkutan tidak melakukan perbaikan sebagaimana diminta dalam SP-1 dan SP-2, serta kembali melakukan pelanggaran terhadap tata tertib dan kewajiban kerja madrasah, berupa:\n1. [Uraian pelanggaran 1, misalnya: tidak hadir tanpa keterangan pada tanggal ___].\n2. [Uraian pelanggaran 2, misalnya: terlambat hadir sebanyak ___ kali pada bulan ___].\n3. [Uraian pelanggaran 3, bila ada].\n\nPelanggaran tersebut dilakukan pada masa berlaku SP-2, bertentangan dengan Tata Tertib Guru dan Tenaga Kependidikan MI Darussalam serta mengganggu kelancaran kegiatan belajar mengajar di madrasah.\n\nSehubungan dengan hal tersebut, kami memberikan Surat Peringatan Ketiga dan Terakhir (SP-3) kepada Saudara dengan ketentuan sebagai berikut:\n1. Surat peringatan ini berlaku selama 3 (tiga) bulan, terhitung sejak tanggal surat ini dikeluarkan, dan menggantikan masa berlaku SP-2.\n2. Saudara diminta menghadap Kepala Madrasah paling lambat [tanggal/hari] untuk pembinaan terakhir dan membuat surat pernyataan bermeterai untuk memperbaiki sikap dan kinerja.\n3. Apabila dalam masa berlaku surat ini Saudara kembali melakukan pelanggaran, madrasah akan menjatuhkan sanksi tertinggi sesuai ketentuan yang berlaku, termasuk pemutusan hubungan kerja, tanpa peringatan tertulis lebih lanjut.",
            ],
            'panggilan_wali' => [
                'subject' => 'Pemanggilan Orang Tua/Wali Murid',
                'recipient_position' => 'Orang Tua / Wali Murid',
                'body' => "Sehubungan dengan perkembangan putra/putri Bapak/Ibu di MI Darussalam, dengan ini kami mengundang Bapak/Ibu untuk hadir ke madrasah guna membicarakan hal yang berkaitan dengan kehadiran siswa yang kurang / perkembangan belajar / sikap dan tata tertib di madrasah.\n\nMengingat pentingnya pertemuan ini bagi kemajuan putra/putri Bapak/Ibu, kami mohon kehadiran tepat waktu. Apabila berhalangan hadir, mohon menghubungi wali kelas agar dapat diatur jadwal pengganti.",
            ],
            'tugas_operator' => [
                'subject' => 'Surat Tugas Operator Madrasah',
                'recipient_position' => 'Tenaga Kependidikan / Operator MI Darussalam',
                'body' => "untuk melaksanakan tugas sebagai Operator Madrasah MI Darussalam pada Tahun Pelajaran {$tp}, dengan uraian tugas sebagai berikut:\n1. Mengelola, memutakhirkan, dan memvalidasi data madrasah, siswa, serta pendidik dan tenaga kependidikan pada aplikasi EMIS.\n2. Mengelola data pada aplikasi SIMPATIKA dan aplikasi lain yang ditetapkan Kementerian Agama.\n3. Membantu penyusunan dan pelaporan administrasi, termasuk ARKAS / e-RDM / Absensi Digital QR Code.\n4. Menjaga kerahasiaan, keamanan, dan keakuratan data madrasah serta akun yang dipercayakan kepadanya.\n5. Menyampaikan laporan pelaksanaan tugas kepada Kepala Madrasah secara berkala dan bila diperlukan.\n\nSurat tugas ini berlaku sejak tanggal [tanggal mulai] sampai dengan [tanggal berakhir/akhir tahun pelajaran], dan dapat ditinjau kembali apabila diperlukan.",
            ],
            'tugas_guru' => [
                'subject' => 'Surat Penugasan Guru',
                'recipient_position' => 'Guru MI Darussalam',
                'body' => "untuk melaksanakan tugas pembelajaran di MI Darussalam pada Semester {$sem} Tahun Pelajaran {$tp}, dengan rincian penugasan:\n- Tugas Pokok: [Guru Kelas / Guru Mata Pelajaran]\n- Kelas: [Kelas yang diampu]\n- Mata Pelajaran: [Mata pelajaran yang diampu]\n- Beban Mengajar: [__] jam pelajaran per minggu\n- Tugas Tambahan: [Wali kelas / pembina ekstrakurikuler / lainnya]\n\nDalam melaksanakan penugasan tersebut, yang bersangkutan berkewajiban untuk:\n1. Menyusun perangkat pembelajaran (modul ajar, program tahunan dan semester) serta melaksanakan pembelajaran sesuai kurikulum yang berlaku di madrasah.\n2. Melaksanakan penilaian, mengolah nilai, dan melaporkan hasil belajar peserta didik.\n3. Membimbing, membina akhlak, dan menjadi teladan bagi peserta didik.\n4. Hadir tepat waktu, menaati tata tertib madrasah, serta menjaga nama baik madrasah.\n5. Melaporkan pelaksanaan tugas kepada Kepala Madrasah secara berkala.\n\nSurat penugasan ini berlaku sejak tanggal [tanggal mulai] sampai dengan [tanggal berakhir/akhir tahun pelajaran], dan dapat ditinjau kembali apabila diperlukan.",
            ],
            'tugas_bimtek' => [
                'subject' => 'Surat Tugas Mengikuti Pelatihan / Bimbingan Teknis (Bimtek)',
                'recipient_position' => 'Guru MI Darussalam',
                'body' => "untuk mengikuti kegiatan Pelatihan / Bimbingan Teknis (Bimtek) sesuai jadwal dan tempat yang tertera di atas.\n\nDalam melaksanakan penugasan tersebut, yang bersangkutan berkewajiban untuk:\n1. Mengikuti seluruh rangkaian kegiatan pelatihan / Bimtek dengan tertib dan penuh tanggung jawab.\n2. Menjaga nama baik {$school->school_name} selama mengikuti kegiatan.\n3. Menyampaikan laporan hasil pelatihan / Bimtek kepada Kepala Madrasah setelah kegiatan selesai.",
            ],
            'lainnya' => [
                'subject' => 'Surat Resmi Madrasah',
                'recipient_position' => 'Pihak Terkait',
                'body' => "Bersama ini Kepala {$school->school_name} menyampaikan pemberitahuan/keterangan resmi terkait pelaksanaan kegiatan administrasi dan pembelajaran di lingkungan madrasah.\n\nDemikian surat ini dibuat agar dapat dipergunakan sebagaimana mestinya.",
            ],
        ];
    }
}
