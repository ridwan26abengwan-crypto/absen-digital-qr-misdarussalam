<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\Classroom;
use App\Models\QrCode;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_kepala_and_guru_can_login_and_rbac_enforced(): void
    {
        // Admin login
        $resAdmin = $this->post('/login', [
            'login' => 'misdarussalam26@gmail.com',
            'password' => 'Darussalam26',
        ]);
        $resAdmin->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Admin');
        $this->get('/pengaturan/madrasah')->assertOk();
        $this->post('/logout')->assertRedirect('/login');

        // Kepala Madrasah login & RBAC restriction (monitoring only)
        $this->post('/login', [
            'login' => 'kepala@misdarussalam.sch.id',
            'password' => 'KepalaMI@2026',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Kepala Madrasah');
        $this->get('/peserta-didik')->assertOk();
        $this->get('/guru')->assertOk();
        $this->get('/absensi/rekap-laporan')->assertOk();
        $this->get('/pengaturan/madrasah')->assertForbidden();
        $this->get('/qr-code')->assertForbidden();
        $this->get('/absensi/manual')->assertForbidden();
        $this->post('/logout');

        // Guru login & RBAC restriction (only assigned classroom)
        $this->post('/login', [
            'login' => 'alisya@misdarussalam.sch.id',
            'password' => 'GuruMI@2026',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Guru');
        $this->get('/guru')->assertForbidden();
        $this->get('/pengaturan/keamanan')->assertForbidden();

        // Guru cannot access another teacher's classroom
        $otherClass = Classroom::where('grade_level', 6)->firstOrFail();
        $this->get("/kelas/{$otherClass->id}")->assertForbidden();

        $ownClass = Classroom::where('grade_level', 1)->firstOrFail();
        $this->get("/kelas/{$ownClass->id}")->assertOk();
    }

    public function test_login_rate_limiting_and_admin_otp_verification(): void
    {
        // Trigger 5 failed attempts -> 6th blocked with rate limit message
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'MIS DARUSSALAM', 'password' => 'wrongpass']);
        }
        $blocked = $this->post('/login', ['login' => 'MIS DARUSSALAM', 'password' => 'Darussalam26']);
        $blocked->assertSessionHasErrors('login');

        // Clear rate limiter by using fresh email + enabling OTP
        AttendanceSetting::current()->update(['require_admin_otp' => true]);
        $admin = User::where('username', 'MIS DARUSSALAM')->firstOrFail();
        $admin->update(['otp_enabled' => true]);

        $this->actingAs($admin);
        $this->get('/dashboard')->assertRedirect('/verifikasi-otp');
    }

    public function test_student_crud_with_unique_nis_nisn_and_auto_qr(): void
    {
        $admin = User::where('username', 'MIS DARUSSALAM')->firstOrFail();
        $classroom = Classroom::firstOrFail();

        $this->actingAs($admin)->withSession(['otp_verified' => true]);

        $this->post('/peserta-didik', [
            'nis' => '20269901',
            'nisn' => '0159999901',
            'full_name' => 'Zidan Al-Kautsar',
            'gender' => 'L',
            'classroom_id' => $classroom->id,
            'is_active' => 1,
        ])->assertRedirect('/peserta-didik');

        $student = Student::where('nis', '20269901')->firstOrFail();
        $this->assertNotNull($student->activeQrCode);
        $this->assertStringStartsWith('MDS-', $student->activeQrCode->token);

        // Duplicate NIS rejected
        $this->post('/peserta-didik', [
            'nis' => '20269901',
            'nisn' => '0159999902',
            'full_name' => 'Siswa Duplikat',
            'gender' => 'L',
            'classroom_id' => $classroom->id,
        ])->assertSessionHasErrors('nis');

        // Update student
        $this->put("/peserta-didik/{$student->id}", [
            'nis' => '20269901',
            'nisn' => '0159999901',
            'full_name' => 'Zidan Al-Kautsar Updated',
            'gender' => 'L',
            'classroom_id' => $classroom->id,
            'is_active' => 1,
        ])->assertRedirect('/peserta-didik');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'full_name' => 'Zidan Al-Kautsar Updated']);
    }

    public function test_teacher_and_classroom_crud(): void
    {
        $admin = User::where('username', 'MIS DARUSSALAM')->firstOrFail();
        $activeYear = SchoolYear::active();
        $this->actingAs($admin)->withSession(['otp_verified' => true]);

        $this->post('/guru', [
            'full_name' => 'Ustadz Sulaiman, S.Pd.I',
            'nip_nuptk' => '199501012025011099',
            'gender' => 'L',
            'email' => 'sulaiman@misdarussalam.sch.id',
            'position' => 'Guru Kelas',
            'username' => 'sulaiman',
            'password' => 'Password123',
            'can_manual_attendance' => 1,
            'is_active' => 1,
        ])->assertRedirect('/guru');

        $teacher = Teacher::where('email', 'sulaiman@misdarussalam.sch.id')->firstOrFail();
        $this->assertDatabaseHas('users', ['username' => 'sulaiman', 'is_active' => true]);

        // Create new classroom
        $this->post('/kelas', [
            'school_year_id' => $activeYear->id,
            'grade_level' => 1,
            'name' => 'Kelas I B',
            'homeroom_teacher_id' => $teacher->id,
            'capacity' => 28,
        ])->assertRedirect('/kelas');

        $this->assertDatabaseHas('classrooms', ['name' => 'Kelas I B']);
    }

    public function test_qr_regeneration_revokes_old_qr_and_scanner_prevents_duplicates(): void
    {
        $admin = User::where('username', 'MIS DARUSSALAM')->firstOrFail();
        $student = Student::firstOrFail();
        $oldQr = $student->activeQrCode;

        $this->actingAs($admin)->withSession(['otp_verified' => true]);

        // Regenerate QR
        $this->post('/qr-code/generate-single', [
            'student_id' => $student->id,
            'regenerate' => 1,
        ])->assertRedirect();

        $oldQr->refresh();
        $this->assertFalse($oldQr->is_active);
        $this->assertNotNull($oldQr->revoked_at);

        $newQr = $student->fresh()->activeQrCode;
        $this->assertNotEquals($oldQr->token, $newQr->token);

        // Scanning old QR returns QR_CODE_TIDAK_AKTIF
        $this->postJson('/scanner/proses', ['token' => $oldQr->token])
            ->assertOk()
            ->assertJson(['ok' => false, 'code' => 'QR_CODE_TIDAK_AKTIF']);

        // Scanning invalid QR returns QR_CODE_TIDAK_VALID
        $this->postJson('/scanner/proses', ['token' => 'MDS-INVALID-TOKEN'])
            ->assertOk()
            ->assertJson(['ok' => false, 'code' => 'QR_CODE_TIDAK_VALID']);

        // Scanning new valid QR succeeds
        $this->postJson('/scanner/proses', ['token' => $newQr->token])
            ->assertOk()
            ->assertJson(['ok' => true, 'code' => 'ABSENSI_BERHASIL']);

        // Duplicate scan on same day returns SISWA_SUDAH_ABSEN
        $this->postJson('/scanner/proses', ['token' => $newQr->token])
            ->assertOk()
            ->assertJson(['ok' => false, 'code' => 'SISWA_SUDAH_ABSEN']);

        $this->assertEquals(1, AttendanceRecord::where('student_id', $student->id)->whereDate('attendance_date', now('Asia/Jakarta')->toDateString())->count());
    }

    public function test_manual_attendance_and_reports_pdf_and_excel_exports(): void
    {
        $admin = User::where('username', 'MIS DARUSSALAM')->firstOrFail();
        $student = Student::firstOrFail();
        $classroom = $student->activeClassAssignment->classroom;

        $this->actingAs($admin)->withSession(['otp_verified' => true]);

        // Manual attendance
        $this->post('/absensi/manual', [
            'attendance_date' => now('Asia/Jakarta')->toDateString(),
            'classroom_id' => $classroom->id,
            'student_id' => $student->id,
            'status' => 'Sakit',
            'notes' => 'Demam ringan',
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance_records', [
            'student_id' => $student->id,
            'status' => 'Sakit',
            'method' => 'Manual',
        ]);

        // Audit log recorded
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.manual_created']);

        // Reports page
        $this->get('/absensi/rekap-laporan?report_type=monthly')->assertOk()->assertSee('MIS DARUSSALAM WANASARI');

        // PDF Export
        $pdfRes = $this->get('/absensi/rekap-laporan/pdf?report_type=monthly');
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Excel Exports (Students, History, Reports)
        $this->get('/peserta-didik/export-excel')->assertOk();
        $this->get('/absensi/riwayat/export-excel')->assertOk();
        $this->get('/absensi/rekap-laporan/excel?report_type=monthly')->assertOk();

        // QR PNG Download & Cards Print/PDF
        $this->get("/qr-code/{$student->id}/download-png")->assertOk();
        $this->get('/qr-code/cetak-kartu?scope=single&student_id=' . $student->id)->assertOk();
        $this->get('/qr-code/cetak-kartu?scope=single&student_id=' . $student->id . '&format=pdf')->assertOk();

        // SQL Backup Download
        $this->get('/pengaturan/backup-database')->assertOk();

        // Additional UI pages smoke check
        $this->get('/qr-code')->assertOk()->assertSee('Generate');
        $this->get('/scanner')->assertOk()->assertSee('Pemindai Kamera QR');
        $this->get('/absensi/manual')->assertOk()->assertSee('Input Satuan Cepat');
        $this->get('/absensi/riwayat')->assertOk()->assertSee('Demam ringan');
        $this->get('/pengaturan/absensi')->assertOk()->assertSee('Asia/Jakarta');
        $this->get('/pengaturan/akun')->assertOk()->assertSee('Manajemen Akun');
        $this->put("/pengaturan/akun/{$admin->id}", [
            'name' => $admin->name,
            'username' => 'MIS DARUSSALAM',
            'email' => 'operator.baru@misdarussalam.sch.id',
            'role_id' => $admin->role_id,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'username' => 'MIS DARUSSALAM',
            'email' => 'operator.baru@misdarussalam.sch.id',
        ]);
        $this->get('/pengaturan/keamanan')->assertOk()->assertSee('Catatan Audit Sistem');

        // Pembuatan Surat Izin Langsung oleh Admin (HTML & PDF + Sync Attendance)
        $this->get('/surat-izin')->assertOk()->assertSee('Persetujuan Tahap 1 (Admin)');
        $todayStr = now('Asia/Jakarta')->toDateString();
        $this->post('/surat-izin/cetak', [
            'student_id' => $student->id,
            'letter_type' => 'izin_tidak_masuk',
            'letter_number' => '421.2/007/MIS-DS/XII/2026',
            'start_date' => $todayStr,
            'end_date' => $todayStr,
            'reason' => 'Acara keluarga',
            'format' => 'html',
            'sync_attendance' => 1,
        ])->assertOk()->assertSee('SURAT IZIN TIDAK MASUK MADRASAH');

        $this->assertDatabaseHas('attendance_records', [
            'student_id' => $student->id,
            'status' => 'Izin',
        ]);

        // Guru Pengajuan -> Admin Setujui -> Kepala Madrasah Setujui -> Guru Unduh PDF
        $guru = User::where('email', 'alisya@misdarussalam.sch.id')->firstOrFail();
        $kepala = User::where('email', 'kepala@misdarussalam.sch.id')->firstOrFail();
        $guruStudent = Student::whereHas('activeClassAssignment.classroom', fn ($q) => $q->where('grade_level', 1))->firstOrFail();

        $this->actingAs($guru);
        $this->get('/surat-izin')->assertOk()->assertSee('Ajukan Surat Izin');
        $this->post('/surat-izin/ajukan', [
            'student_id' => $guruStudent->id,
            'parent_name' => 'Bapak Ahmad Fauzi',
            'reason' => 'Keperluan keluarga mendadak',
        ])->assertRedirect('/surat-izin');

        $leaveReq = \App\Models\LeaveLetter::where('requested_by', $guru->id)->latest('id')->firstOrFail();
        $this->assertEquals('pending_admin', $leaveReq->status);

        // Guru cannot approve, direct-print, or download PDF while pending
        $this->post("/surat-izin/{$leaveReq->id}/setujui-admin")->assertForbidden();
        $this->post("/surat-izin/{$leaveReq->id}/setujui-kepala")->assertForbidden();
        $this->post('/surat-izin/cetak', [])->assertForbidden();
        $this->get("/surat-izin/{$leaveReq->id}/pdf")->assertForbidden();

        // Kepala Madrasah cannot approve before Admin
        $this->actingAs($kepala);
        $this->post("/surat-izin/{$leaveReq->id}/setujui-kepala")->assertStatus(422);

        // Step 1: Admin approves -> status becomes pending_headmaster (PDF still blocked for Guru)
        $this->actingAs($admin)->withSession(['otp_verified' => true]);
        $this->post("/surat-izin/{$leaveReq->id}/setujui-admin")->assertRedirect();
        $this->assertEquals('pending_headmaster', $leaveReq->fresh()->status);

        $this->actingAs($guru);
        $this->get("/surat-izin/{$leaveReq->id}/pdf")->assertForbidden();

        // Step 2: Kepala Madrasah approves -> status becomes approved -> Guru downloads PDF
        $this->actingAs($kepala);
        $this->get('/surat-izin')->assertOk()->assertSee('Persetujuan Tahap Akhir (Kepala Madrasah)');
        $this->post("/surat-izin/{$leaveReq->id}/setujui-kepala", ['sync_attendance' => 1])->assertRedirect();
        $this->assertEquals('approved', $leaveReq->fresh()->status);

        $this->actingAs($guru);
        $guruPdf = $this->get("/surat-izin/{$leaveReq->id}/pdf");
        $guruPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $guruPdf->headers->get('content-type'));

        $this->actingAs($admin)->withSession(['otp_verified' => true]);

        // Kepala Madrasah buat surat resmi -> dikirim ke Admin -> Admin kirim ke Guru -> Guru unduh PDF
        $this->actingAs($kepala);
        $this->get('/surat-resmi')->assertOk()->assertSee('Formulir Surat Resmi Kepala Madrasah');
        $this->post('/surat-resmi', [
            'category' => 'tugas_bimtek',
            'letter_number' => '421.2/SK-001/MIS-DS/XII/2026',
            'subject' => 'Surat Tugas Bimtek Kurikulum Merdeka',
            'recipient_name' => 'Ustadzah Alisya Rahmah, S.Pd.I',
            'recipient_position' => 'Wali Kelas I',
            'event_date' => $todayStr,
            'event_time' => '08.00 WIB',
            'event_location' => 'Aula Kemenag Subang',
            'body' => 'Ditugaskan mengikuti Bimtek Kurikulum Merdeka.',
        ])->assertRedirect('/surat-resmi');

        $official = \App\Models\OfficialLetter::latest('id')->firstOrFail();
        $this->assertEquals('sent_to_admin', $official->status);

        // Guru cannot view before Admin forwards it
        $this->actingAs($guru);
        $this->get("/surat-resmi/{$official->id}/cetak")->assertForbidden();

        // Admin forwards letter to Guru account
        $this->actingAs($admin)->withSession(['otp_verified' => true]);
        $this->get('/surat-resmi')->assertOk()->assertSee('421.2/SK-001/MIS-DS/XII/2026');
        $this->post("/surat-resmi/{$official->id}/kirim-guru", [
            'target_user_id' => $guru->id,
        ])->assertRedirect();
        $this->assertEquals('sent_to_teacher', $official->fresh()->status);

        // Guru can now view & download PDF
        $this->actingAs($guru);
        $this->get('/surat-resmi')->assertOk()->assertSee('421.2/SK-001/MIS-DS/XII/2026');
        $officialPdf = $this->get("/surat-resmi/{$official->id}/cetak?format=pdf");
        $officialPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $officialPdf->headers->get('content-type'));

        $this->actingAs($admin)->withSession(['otp_verified' => true]);

        // Delete all attendance history (Admin only)
        $this->delete('/absensi/riwayat/hapus-semua')->assertRedirect();
        $this->assertEquals(0, AttendanceRecord::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.deleted_all']);

        // Delete all students (Admin only)
        $this->delete('/peserta-didik/hapus-semua')->assertRedirect('/peserta-didik');
        $this->assertEquals(0, Student::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.deleted_all']);
    }
}
