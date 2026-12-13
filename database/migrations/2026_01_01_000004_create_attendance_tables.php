<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->default('Jadwal Reguler Pagi');
            $table->time('start_time')->default('06:00:00');
            $table->time('on_time_deadline')->default('07:15:00');
            $table->time('late_deadline')->default('09:00:00');
            $table->json('active_days'); // ["Mon","Tue","Wed","Thu","Fri","Sat"]
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('allow_outside_schedule')->default(false);
            $table->boolean('require_active_student')->default(true);
            $table->boolean('auto_mark_absent')->default(false);
            $table->boolean('allow_teacher_manual_attendance')->default(true);
            $table->boolean('allow_headmaster_edit')->default(false);
            $table->boolean('allow_forgot_password')->default(true);
            $table->boolean('require_admin_otp')->default(false);
            $table->string('timezone', 50)->default('Asia/Jakarta');
            $table->text('policy_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->foreignId('qr_code_id')->nullable()->constrained('qr_codes')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('attendance_date');
            $table->time('check_in_time')->nullable();
            $table->enum('status', ['Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpa'])->default('Hadir');
            $table->enum('method', ['QR', 'Manual'])->default('QR');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            // Prevent duplicate attendance on the same day even under concurrent QR scans
            $table->unique(['student_id', 'attendance_date'], 'att_student_date_unique');
            $table->index(['attendance_date', 'status']);
            $table->index(['classroom_id', 'attendance_date']);
            $table->index(['school_year_id', 'attendance_date']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('title', 120);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_settings');
        Schema::dropIfExists('attendance_schedules');
    }
};
