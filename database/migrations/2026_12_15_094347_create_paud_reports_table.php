<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paud_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            // 3 Elemen Capaian Pembelajaran + P5 Kurikulum Merdeka PAUD
            $table->text('religion_moral_narrative')->nullable(); // Nilai Agama & Budi Pekerti
            $table->json('religion_moral_photos')->nullable();

            $table->text('identity_narrative')->nullable(); // Jati Diri
            $table->json('identity_photos')->nullable();

            $table->text('literacy_steam_narrative')->nullable(); // Dasar Literasi & STEAM
            $table->json('literacy_steam_photos')->nullable();

            $table->text('p5_narrative')->nullable(); // Projek Penguatan Profil Pelajar Pancasila
            $table->json('p5_photos')->nullable();

            // Refleksi, Pertumbuhan Fisik & Kehadiran
            $table->text('teacher_reflection')->nullable();
            $table->text('parent_feedback')->nullable();
            $table->decimal('height_cm', 5, 2)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->integer('sick_days')->default(0);
            $table->integer('permit_days')->default(0);
            $table->integer('absent_days')->default(0);

            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamps();

            $table->unique(['tenant_id', 'academic_period_id', 'student_id'], 'unique_student_period_report');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paud_reports');
    }
};
