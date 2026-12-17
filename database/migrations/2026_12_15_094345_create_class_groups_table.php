<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name'); // Contoh: "Kelompok B (5-6 Tahun)"
            $table->string('level')->nullable(); // Contoh: "TK-A", "TK-B", "KB"
            $table->timestamps();

            $table->index(['tenant_id', 'academic_period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_groups');
    }
};
