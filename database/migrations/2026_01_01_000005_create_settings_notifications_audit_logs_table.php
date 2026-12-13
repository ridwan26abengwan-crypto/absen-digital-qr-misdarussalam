<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('foundation_name', 150)->default('YPI-DTQ');
            $table->string('school_name', 150)->default('MIS DARUSSALAM WANASARI');
            $table->string('madrasah_level', 100)->default('MADRASAH IBTIDAIYAH DARUSSALAM');
            $table->string('nsm', 50)->nullable();
            $table->string('npsn', 50)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('website', 120)->nullable();
            $table->string('headmaster_name', 120)->nullable();
            $table->string('headmaster_nip', 50)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('card_header_title', 100)->default('MIS DARUSSALAM');
            $table->string('card_footer_text', 100)->default('KARTU ABSENSI DIGITAL');
            $table->string('tagline', 160)->default('Madrasah Digital, Disiplin, dan Berkarakter Islami');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('message');
            $table->enum('type', ['info', 'success', 'warning', 'danger'])->default('info');
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('description', 255);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('school_settings');
    }
};
