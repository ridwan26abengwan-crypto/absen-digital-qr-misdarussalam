<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('letter_type', 40)->default('izin_tidak_masuk');
            $table->string('letter_number', 80)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('leave_time', 10)->nullable();
            $table->string('parent_name', 120);
            $table->string('parent_phone', 30)->nullable();
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->string('admin_notes', 255)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['requested_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_letters');
    }
};
