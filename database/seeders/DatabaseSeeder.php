<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSchedule;
use App\Models\AttendanceSetting;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentClassAssignment;
use App\Models\Teacher;
use App\Models\User;
use App\Services\QrCodeService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::firstOrCreate(
            ['name' => Role::ADMIN],
            ['display_name' => 'Admin / Operator', 'description' => 'Akses penuh manajemen madrasah, absensi, QR, dan keamanan']
        );
        $kepalaRole = Role::firstOrCreate(
            ['name' => Role::KEPALA_MADRASAH],
            ['display_name' => 'Kepala Madrasah', 'description' => 'Monitoring statistik madrasah, rekap kehadiran, dan cetak laporan']
        );
        $guruRole = Role::firstOrCreate(
            ['name' => Role::GURU],
            ['display_name' => 'Guru / Wali Kelas', 'description' => 'Mengelola dan memantau kehadiran peserta didik pada kelas binaan']
        );

        // 2. Madrasah & Attendance Settings
        SchoolSetting::firstOrCreate([], [
            'foundation_name' => 'YPI-DTQ',
            'school_name' => 'MIS DARUSSALAM WANASARI',
            'madrasah_level' => 'MADRASAH IBTIDAIYAH DARUSSALAM',
            'nsm' => null,
            'npsn' => null,
            'address' => 'Jl. Wanasari RT.003 RW.003 Desa Pinangsari, Kecamatan Ciasem, Kabupaten Subang.',
            'phone' => null,
            'email' => null,
            'headmaster_name' => 'Kepala Madrasah MIS Darussalam',
            'card_header_title' => 'MIS DARUSSALAM',
            'card_footer_text' => 'KARTU ABSENSI DIGITAL',
            'tagline' => 'Madrasah Digital, Disiplin, dan Berkarakter Islami',
        ]);

        AttendanceSetting::firstOrCreate([], [
            'allow_outside_schedule' => true,
            'require_active_student' => true,
            'auto_mark_absent' => false,
            'allow_teacher_manual_attendance' => true,
            'allow_headmaster_edit' => false,
            'allow_forgot_password' => true,
            'require_admin_otp' => false,
            'timezone' => 'Asia/Jakarta',
            'policy_notes' => 'Peserta didik wajib hadir sebelum pukul 07:15 WIB. Keterlambatan tercatat otomatis setelah pukul 07:15 WIB.',
        ]);

        AttendanceSchedule::firstOrCreate(
            ['name' => 'Jadwal Reguler Pagi MI'],
            [
                'start_time' => '06:00:00',
                'on_time_deadline' => '07:15:00',
                'late_deadline' => '10:00:00',
                'active_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                'is_active' => true,
            ]
        );

        // 3. School Year
        $activeYear = SchoolYear::firstOrCreate(
            ['name' => '2026/2027', 'semester' => 'Ganjil'],
            [
                'start_date' => '2026-07-13',
                'end_date' => '2026-12-19',
                'is_active' => true,
            ]
        );

        // 4. Initial Users (Admin & Kepala Madrasah)
        $adminPassword = env('SEED_ADMIN_PASSWORD', 'Darussalam26');
        $kepalaPassword = env('SEED_KEPALA_PASSWORD', 'KepalaMI@2026');
        $guruPassword = env('SEED_GURU_PASSWORD', 'GuruMI@2026');

        User::firstOrCreate(
            ['email' => 'misdarussalam26@gmail.com'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Operator MIS Darussalam',
                'username' => 'MIS DARUSSALAM',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
                'otp_enabled' => false,
            ]
        );

        User::firstOrCreate(
            ['email' => 'kepala@misdarussalam.sch.id'],
            [
                'role_id' => $kepalaRole->id,
                'name' => 'Kepala Madrasah',
                'username' => 'kepalamadrasah',
                'password' => Hash::make($kepalaPassword),
                'is_active' => true,
                'otp_enabled' => false,
            ]
        );

        // 5. Teachers (Kelas 1 - 6 Wali Kelas)
        $teacherSeeds = [
            ['name' => 'Ustadzah Alisya Rahmah, S.Pd.I', 'username' => 'guru1', 'email' => 'alisya@misdarussalam.sch.id', 'gender' => 'P', 'position' => 'Wali Kelas I', 'nip' => '199401012020012001', 'grade' => 1],
            ['name' => 'Ustadzah Nurwahidah, S.Pd.I', 'username' => 'guru2', 'email' => 'nurwahidah@misdarussalam.sch.id', 'gender' => 'P', 'position' => 'Wali Kelas II', 'nip' => '199203152019032002', 'grade' => 2],
            ['name' => 'Ustadz Ridwan Hakim, S.Pd', 'username' => 'guru3', 'email' => 'ridwan@misdarussalam.sch.id', 'gender' => 'L', 'position' => 'Wali Kelas III', 'nip' => '199005102018011003', 'grade' => 3],
            ['name' => 'Ustadz Hasib Mashuri, S.Pd.I', 'username' => 'guru4', 'email' => 'hasib@misdarussalam.sch.id', 'gender' => 'L', 'position' => 'Wali Kelas IV', 'nip' => '198908172017011004', 'grade' => 4],
            ['name' => 'Ustadz Ahmad Fadloli, S.Pd.I', 'username' => 'guru5', 'email' => 'fadloli@misdarussalam.sch.id', 'gender' => 'L', 'position' => 'Wali Kelas V', 'nip' => '198811042016011005', 'grade' => 5],
            ['name' => 'Ustadzah Alin Marlinda, S.Pd', 'username' => 'guru6', 'email' => 'alin@misdarussalam.sch.id', 'gender' => 'P', 'position' => 'Wali Kelas VI', 'nip' => '198706222015012006', 'grade' => 6],
        ];

        $classroomsByGrade = [];

        foreach ($teacherSeeds as $t) {
            $user = User::firstOrCreate(
                ['email' => $t['email']],
                [
                    'role_id' => $guruRole->id,
                    'name' => $t['name'],
                    'username' => $t['username'],
                    'password' => Hash::make($guruPassword),
                    'is_active' => true,
                ]
            );

            $teacher = Teacher::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name' => $t['name'],
                    'nip_nuptk' => $t['nip'],
                    'gender' => $t['gender'],
                    'address' => 'Desa Pinangsari, Kec. Ciasem, Kab. Subang',
                    'phone' => '08123456780' . $t['grade'],
                    'email' => $t['email'],
                    'position' => $t['position'],
                    'can_manual_attendance' => true,
                    'is_active' => true,
                ]
            );

            $roman = ['1' => 'I', '2' => 'II', '3' => 'III', '4' => 'IV', '5' => 'V', '6' => 'VI'][(string) $t['grade']];
            $classroom = Classroom::firstOrCreate(
                ['school_year_id' => $activeYear->id, 'name' => "Kelas {$roman}"],
                [
                    'homeroom_teacher_id' => $teacher->id,
                    'grade_level' => $t['grade'],
                    'capacity' => 32,
                ]
            );

            $classroomsByGrade[$t['grade']] = $classroom;
        }

        // 6. Sample Students across grades 1-6 with unique NIS, NISN, and QR tokens
        $studentSeeds = [
            ['nis' => '20260101', 'nisn' => '0151000101', 'name' => 'Muhammad Rayyan Al-Fatih', 'gender' => 'L', 'grade' => 1, 'parent' => 'Bapak Ahmad Fauzi'],
            ['nis' => '20260102', 'nisn' => '0151000102', 'name' => 'Aisyah Humaira Zahra', 'gender' => 'P', 'grade' => 1, 'parent' => 'Ibu Siti Aminah'],
            ['nis' => '20260201', 'nisn' => '0141000201', 'name' => 'Zayd Abdurrahman', 'gender' => 'L', 'grade' => 2, 'parent' => 'Bapak Hendra Wijaya'],
            ['nis' => '20260202', 'nisn' => '0141000202', 'name' => 'Fatimah Az-Zahra', 'gender' => 'P', 'grade' => 2, 'parent' => 'Ibu Rahmawati'],
            ['nis' => '20260301', 'nisn' => '0131000301', 'name' => 'Ibrahim Malik Pratama', 'gender' => 'L', 'grade' => 3, 'parent' => 'Bapak Dedi Kurniawan'],
            ['nis' => '20260302', 'nisn' => '0131000302', 'name' => 'Khadijah Nabila Putri', 'gender' => 'P', 'grade' => 3, 'parent' => 'Ibu Nurhayati'],
            ['nis' => '20260401', 'nisn' => '0121000401', 'name' => 'Umar Faruq Al-Ghazali', 'gender' => 'L', 'grade' => 4, 'parent' => 'Bapak Hasan Basri'],
            ['nis' => '20260402', 'nisn' => '0121000402', 'name' => 'Maryam Salma Azkia', 'gender' => 'P', 'grade' => 4, 'parent' => 'Ibu Dewi Sartika'],
            ['nis' => '20260501', 'nisn' => '0111000501', 'name' => 'Yusuf Habibi Ramadhan', 'gender' => 'L', 'grade' => 5, 'parent' => 'Bapak Supriyadi'],
            ['nis' => '20260502', 'nisn' => '0111000502', 'name' => 'Zainab Kayla Maharani', 'gender' => 'P', 'grade' => 5, 'parent' => 'Ibu Mulyani'],
            ['nis' => '20260601', 'nisn' => '0101000601', 'name' => 'Bilal Arkananta Hidayat', 'gender' => 'L', 'grade' => 6, 'parent' => 'Bapak Taufik Hidayat'],
            ['nis' => '20260602', 'nisn' => '0101000602', 'name' => 'Hafshah Aulia Rahmah', 'gender' => 'P', 'grade' => 6, 'parent' => 'Ibu Laila Sari'],
        ];

        $qrService = app(QrCodeService::class);
        $createdStudents = [];

        foreach ($studentSeeds as $idx => $s) {
            $student = Student::firstOrCreate(
                ['nis' => $s['nis']],
                [
                    'nisn' => $s['nisn'],
                    'full_name' => $s['name'],
                    'gender' => $s['gender'],
                    'birth_place' => 'Subang',
                    'birth_date' => Carbon::now()->subYears(6 + $s['grade'])->subDays($idx * 17)->toDateString(),
                    'address' => 'Dusun Wanasari RT 00' . (($idx % 4) + 1) . ' Desa Pinangsari, Ciasem, Subang',
                    'parent_name' => $s['parent'],
                    'parent_phone' => '0852100010' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'is_active' => true,
                ]
            );

            $classroom = $classroomsByGrade[$s['grade']];
            StudentClassAssignment::firstOrCreate(
                ['student_id' => $student->id, 'school_year_id' => $activeYear->id],
                ['classroom_id' => $classroom->id, 'is_active' => true, 'assigned_at' => now()]
            );

            $qr = $qrService->issueForStudent($student, false, 1);
            $createdStudents[] = [$student, $classroom, $qr];
        }

        // 7. Seed realistic recent attendance records (past 5 school days, excluding today so user can test live scanning)
        $now = Carbon::now('Asia/Jakarta');
        for ($daysAgo = 5; $daysAgo >= 1; $daysAgo--) {
            $date = $now->copy()->subDays($daysAgo);
            if ($date->isSunday()) {
                continue;
            }
            $dateStr = $date->toDateString();

            foreach ($createdStudents as $i => [$student, $classroom, $qr]) {
                $mod = ($i + $daysAgo) % 10;
                $status = match (true) {
                    $mod === 8 => AttendanceRecord::STATUS_TERLAMBAT,
                    $mod === 9 && $daysAgo % 2 === 0 => AttendanceRecord::STATUS_SAKIT,
                    $mod === 9 => AttendanceRecord::STATUS_IZIN,
                    default => AttendanceRecord::STATUS_HADIR,
                };

                $method = in_array($status, [AttendanceRecord::STATUS_SAKIT, AttendanceRecord::STATUS_IZIN], true)
                    ? 'Manual'
                    : 'QR';

                $time = match ($status) {
                    AttendanceRecord::STATUS_HADIR => sprintf('06:%02d:15', 30 + (($i * 3) % 25)),
                    AttendanceRecord::STATUS_TERLAMBAT => sprintf('07:%02d:05', 20 + (($i * 4) % 25)),
                    default => null,
                };

                AttendanceRecord::firstOrCreate(
                    ['student_id' => $student->id, 'attendance_date' => $dateStr],
                    [
                        'classroom_id' => $classroom->id,
                        'school_year_id' => $activeYear->id,
                        'qr_code_id' => $method === 'QR' ? $qr->id : null,
                        'recorded_by' => 1,
                        'check_in_time' => $time,
                        'status' => $status,
                        'method' => $method,
                        'notes' => $method === 'QR' ? 'Tercatat otomatis oleh sistem' : 'Keterangan orang tua/wali',
                    ]
                );
            }
        }
    }
}
