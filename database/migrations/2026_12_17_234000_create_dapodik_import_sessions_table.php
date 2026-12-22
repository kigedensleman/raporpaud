<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dapodik_import_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('npsn', 8);
            $table->json('datasets');
            $table->char('secret_hash', 64)->unique();
            $table->string('status', 24)->default('awaiting_helper');
            $table->string('class_csv_path')->nullable();
            $table->string('student_csv_path')->nullable();
            $table->char('class_sha256', 64)->nullable();
            $table->char('student_sha256', 64)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'user_id', 'status'], 'dapodik_sessions_tenant_user_status_index');
            $table->index('expires_at', 'dapodik_sessions_expires_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dapodik_import_sessions');
    }
};
