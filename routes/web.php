<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveLetterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficialLetterController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetToken'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Admin OTP Verification
    Route::get('/verifikasi-otp', [AuthController::class, 'showOtpNotice'])->name('otp.notice');
    Route::post('/verifikasi-otp', [AuthController::class, 'verifyOtp'])->name('otp.verify');
    Route::post('/verifikasi-otp/kirim-ulang', [AuthController::class, 'resendOtp'])->name('otp.resend');

    Route::middleware('otp.verified')->group(function () {
        // Dashboard (Role-adaptive: Admin, Kepala Madrasah, Guru)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Notifications
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

        // Students (View for all authenticated roles scoped by role; CRUD/Import for Admin only)
        Route::get('/peserta-didik', [StudentController::class, 'index'])->name('students.index');
        Route::get('/peserta-didik/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');

        Route::middleware('role:admin')->group(function () {
            Route::post('/peserta-didik', [StudentController::class, 'store'])->name('students.store');
            Route::delete('/peserta-didik/hapus-semua', [StudentController::class, 'destroyAll'])->name('students.destroyAll');
            Route::put('/peserta-didik/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::delete('/peserta-didik/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
            Route::get('/peserta-didik/template-excel', [StudentController::class, 'downloadTemplate'])->name('students.template');
            Route::post('/peserta-didik/import', [StudentController::class, 'import'])->name('students.import');
            Route::get('/peserta-didik/export-excel', [StudentController::class, 'exportExcel'])->name('students.export');
        });

        // Teachers (View for Admin & Kepala Madrasah; CRUD for Admin only)
        Route::middleware('role:admin,kepala_madrasah')->group(function () {
            Route::get('/guru', [TeacherController::class, 'index'])->name('teachers.index');
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('/guru', [TeacherController::class, 'store'])->name('teachers.store');
            Route::put('/guru/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
            Route::post('/guru/{teacher}/reset-password', [TeacherController::class, 'resetPassword'])->name('teachers.resetPassword');
            Route::post('/guru/{teacher}/toggle-status', [TeacherController::class, 'toggleStatus'])->name('teachers.toggleStatus');
            Route::delete('/guru/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
        });

        // Classrooms / Rombel (View scoped by role; CRUD for Admin only)
        Route::get('/kelas', [ClassroomController::class, 'index'])->name('classrooms.index');
        Route::get('/kelas/{classroom}', [ClassroomController::class, 'show'])->whereNumber('classroom')->name('classrooms.show');

        Route::middleware('role:admin')->group(function () {
            Route::post('/kelas', [ClassroomController::class, 'store'])->name('classrooms.store');
            Route::put('/kelas/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
            Route::delete('/kelas/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');
            Route::post('/kelas/{classroom}/assign-student', [ClassroomController::class, 'assignStudent'])->name('classrooms.assignStudent');
            Route::post('/kelas/{classroom}/move-student', [ClassroomController::class, 'moveStudent'])->name('classrooms.moveStudent');
        });

        // QR Code Generator & ID Cards (Admin only)
        Route::middleware('role:admin')->group(function () {
            Route::get('/qr-code', [QrCodeController::class, 'index'])->name('qrcodes.index');
            Route::post('/qr-code/generate-single', [QrCodeController::class, 'generateSingle'])->name('qrcodes.generateSingle');
            Route::post('/qr-code/generate-bulk', [QrCodeController::class, 'generateBulk'])->name('qrcodes.generateBulk');
            Route::get('/qr-code/{student}/download-png', [QrCodeController::class, 'downloadPng'])->name('qrcodes.downloadPng');
            Route::get('/qr-code/cetak-kartu', [QrCodeController::class, 'printCards'])->name('qrcodes.printCards');
        });

        // QR Scanner (Admin & Guru)
        Route::middleware('role:admin,guru')->group(function () {
            Route::get('/scanner', [ScanController::class, 'index'])->name('scan.index');
            Route::post('/scanner/proses', [ScanController::class, 'process'])->name('scan.process');
        });

        // Attendance Manual, History & Reports
        Route::get('/absensi/manual', [AttendanceController::class, 'manual'])->name('attendance.manual');
        Route::post('/absensi/manual', [AttendanceController::class, 'storeManual'])->name('attendance.manual.store');
        Route::post('/absensi/manual-massal', [AttendanceController::class, 'storeBulkManual'])->name('attendance.manual.bulk');

        Route::get('/absensi/riwayat', [AttendanceController::class, 'history'])->name('attendance.history');
        Route::delete('/absensi/riwayat/hapus-semua', [AttendanceController::class, 'destroyAllHistory'])->name('attendance.history.destroyAll');
        Route::put('/absensi/riwayat/{record}', [AttendanceController::class, 'updateRecord'])->name('attendance.history.update');
        Route::delete('/absensi/riwayat/{record}', [AttendanceController::class, 'destroyRecord'])->name('attendance.history.destroy');
        Route::get('/absensi/riwayat/export-excel', [AttendanceController::class, 'exportHistoryExcel'])->name('attendance.history.export');

        Route::get('/absensi/rekap-laporan', [AttendanceController::class, 'reports'])->name('attendance.reports');
        Route::get('/absensi/rekap-laporan/pdf', [AttendanceController::class, 'exportReportPdf'])->name('attendance.reports.pdf');
        Route::get('/absensi/rekap-laporan/excel', [AttendanceController::class, 'exportReportExcel'])->name('attendance.reports.excel');

        // Pengajuan & Persetujuan Surat Izin (Guru -> Admin -> Kepala Madrasah)
        Route::middleware('role:admin,kepala_madrasah,guru')->group(function () {
            Route::get('/surat-izin', [LeaveLetterController::class, 'index'])->name('leaveLetters.index');
            Route::get('/surat-izin/{leaveLetter}/pdf', [LeaveLetterController::class, 'downloadPdf'])->name('leaveLetters.pdf');
        });

        Route::middleware('role:admin,guru')->group(function () {
            Route::post('/surat-izin/ajukan', [LeaveLetterController::class, 'submitRequest'])->name('leaveLetters.request');
        });

        Route::middleware('role:admin,kepala_madrasah')->group(function () {
            Route::post('/surat-izin/{leaveLetter}/tolak', [LeaveLetterController::class, 'reject'])->name('leaveLetters.reject');
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('/surat-izin/cetak', [LeaveLetterController::class, 'generate'])->name('leaveLetters.generate');
            Route::post('/surat-izin/{leaveLetter}/setujui-admin', [LeaveLetterController::class, 'approveAdmin'])->name('leaveLetters.approveAdmin');
        });

        Route::middleware('role:kepala_madrasah')->group(function () {
            Route::post('/surat-izin/{leaveLetter}/setujui-kepala', [LeaveLetterController::class, 'approveHeadmaster'])->name('leaveLetters.approveHeadmaster');
        });

        // Surat Resmi Kepala Madrasah (SP 1-3, Penugasan Operator, Bimtek, Panggilan Wali)
        Route::middleware('role:admin,kepala_madrasah,guru')->group(function () {
            Route::get('/surat-resmi', [OfficialLetterController::class, 'index'])->name('officialLetters.index');
            Route::get('/surat-resmi/{officialLetter}/cetak', [OfficialLetterController::class, 'show'])->name('officialLetters.show');
        });

        Route::middleware('role:kepala_madrasah')->group(function () {
            Route::post('/surat-resmi', [OfficialLetterController::class, 'store'])->name('officialLetters.store');
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('/surat-resmi/{officialLetter}/kirim-guru', [OfficialLetterController::class, 'forwardToTeacher'])->name('officialLetters.forward');
        });

        // Settings (Admin only)
        Route::middleware('role:admin')->prefix('pengaturan')->name('settings.')->group(function () {
            Route::get('/madrasah', [SettingController::class, 'school'])->name('school');
            Route::post('/madrasah', [SettingController::class, 'updateSchool'])->name('school.update');
            Route::post('/tahun-pelajaran', [SettingController::class, 'storeSchoolYear'])->name('schoolYears.store');
            Route::post('/tahun-pelajaran/{schoolYear}/aktifkan', [SettingController::class, 'activateSchoolYear'])->name('schoolYears.activate');

            Route::get('/absensi', [SettingController::class, 'attendance'])->name('attendance');
            Route::post('/absensi', [SettingController::class, 'updateAttendance'])->name('attendance.update');
            Route::post('/hari-libur', [SettingController::class, 'storeHoliday'])->name('holidays.store');
            Route::delete('/hari-libur/{holiday}', [SettingController::class, 'destroyHoliday'])->name('holidays.destroy');

            Route::get('/akun', [SettingController::class, 'accounts'])->name('accounts');
            Route::post('/akun', [SettingController::class, 'storeAccount'])->name('accounts.store');
            Route::put('/akun/{user}', [SettingController::class, 'updateAccount'])->name('accounts.update');

            Route::get('/keamanan', [SettingController::class, 'security'])->name('security');
            Route::post('/keamanan', [SettingController::class, 'updateSecurity'])->name('security.update');
            Route::get('/backup-database', [SettingController::class, 'backupDatabase'])->name('backup');
        });
    });
});
