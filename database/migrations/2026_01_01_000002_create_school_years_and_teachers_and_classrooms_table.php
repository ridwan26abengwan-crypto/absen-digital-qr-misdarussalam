<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30); // e.g., 2026/2027
            $table->enum('semester', ['Ganjil', 'Genap'])->default('Ganjil');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();

            $table->unique(['name', 'semester']);
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('full_name', 120);
            $table->string('nip_nuptk', 50)->nullable()->unique();
            $table->enum('gender', ['L', 'P'])->default('L');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('position', 80)->default('Guru Kelas');
            $table->string('photo_path')->nullable();
            $table->boolean('can_manual_attendance')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->constrained('school_years')->restrictOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->unsignedTinyInteger('grade_level'); // 1..6
            $table->string('name', 50); // e.g., 1A, 2B, 6A
            $table->unsignedSmallInteger('capacity')->default(32);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_year_id', 'name']);
            $table->index(['school_year_id', 'grade_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('school_years');
    }
};
