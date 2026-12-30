<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_letters', function (Blueprint $table) {
            $table->string('status', 30)->default('pending_admin')->change();
            $table->foreignId('admin_approved_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            $table->timestamp('admin_approved_at')->nullable()->after('admin_approved_by');
            $table->foreignId('headmaster_approved_by')->nullable()->after('admin_approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('headmaster_approved_at')->nullable()->after('headmaster_approved_by');
            $table->string('headmaster_notes', 255)->nullable()->after('admin_notes');
        });

        DB::table('leave_letters')->where('status', 'pending')->update(['status' => 'pending_admin']);
    }

    public function down(): void
    {
        Schema::table('leave_letters', function (Blueprint $table) {
            $table->dropForeign(['admin_approved_by']);
            $table->dropForeign(['headmaster_approved_by']);
            $table->dropColumn([
                'admin_approved_by',
                'admin_approved_at',
                'headmaster_approved_by',
                'headmaster_approved_at',
                'headmaster_notes',
            ]);
        });
    }
};
