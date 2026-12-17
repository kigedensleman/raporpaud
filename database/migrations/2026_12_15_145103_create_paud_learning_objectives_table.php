<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paud_learning_objectives', function (Blueprint $table) {
            $table->id();
            // NULL = Template Nasional (dipakai semua PAUD), terisi = Kustom milik PAUD tertentu
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->enum('aspect', ['religion_moral', 'identity', 'literacy_steam', 'p5']);
            $table->string('level')->nullable(); // KB, TK-A, TK-B, atau NULL (semua usia)
            $table->string('phrase'); // Frasa perilaku, misal: "mengenal dan melafalkan doa-doa harian"
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['aspect', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paud_learning_objectives');
    }
};
