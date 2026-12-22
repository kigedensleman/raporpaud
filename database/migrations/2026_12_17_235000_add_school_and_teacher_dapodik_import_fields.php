<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dapodik_import_sessions', function (Blueprint $table): void {
            $table->string('school_csv_path')->nullable();
            $table->char('school_sha256', 64)->nullable();
            $table->string('teacher_csv_path')->nullable();
            $table->char('teacher_sha256', 64)->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('dapodik_ptk_id', 64)->nullable();
            $table->unique(['tenant_id', 'dapodik_ptk_id'], 'users_tenant_dapodik_ptk_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_tenant_dapodik_ptk_unique');
            $table->dropColumn('dapodik_ptk_id');
        });

        Schema::table('dapodik_import_sessions', function (Blueprint $table): void {
            $table->dropColumn([
                'school_csv_path',
                'school_sha256',
                'teacher_csv_path',
                'teacher_sha256',
            ]);
        });
    }
};
