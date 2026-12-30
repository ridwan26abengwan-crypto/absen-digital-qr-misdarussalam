<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('official_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('forwarded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('category', 50)->index();
            $table->string('letter_number', 80);
            $table->string('subject', 180);
            $table->string('recipient_name', 150);
            $table->string('recipient_position', 150)->nullable();
            $table->date('event_date')->nullable();
            $table->date('event_end_date')->nullable();
            $table->string('event_time', 30)->nullable();
            $table->string('event_location', 180)->nullable();
            $table->text('body');
            $table->string('status', 30)->default('sent_to_admin')->index();
            $table->timestamp('forwarded_at')->nullable();
            $table->timestamps();

            $table->index(['target_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_letters');
    }
};
