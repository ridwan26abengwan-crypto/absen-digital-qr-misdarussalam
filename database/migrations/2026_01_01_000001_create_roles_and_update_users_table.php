<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('display_name', 100);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->after('id')->constrained('roles')->restrictOnDelete();
            $table->string('username', 60)->unique()->after('name');
            $table->string('avatar_path')->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('password');
            $table->boolean('otp_enabled')->default(false)->after('is_active');
            $table->string('otp_code_hash')->nullable()->after('otp_enabled');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_code_hash');
            $table->timestamp('last_login_at')->nullable()->after('otp_expires_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes();

            $table->index(['role_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropIndex(['role_id', 'is_active']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'role_id',
                'username',
                'avatar_path',
                'is_active',
                'otp_enabled',
                'otp_code_hash',
                'otp_expires_at',
                'last_login_at',
                'last_login_ip',
            ]);
        });

        Schema::dropIfExists('roles');
    }
};
