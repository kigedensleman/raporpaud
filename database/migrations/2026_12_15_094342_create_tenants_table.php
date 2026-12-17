<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Nama PAUD, Pesantren, Sekolah, atau Kampus
            $table->string('slug')->unique(); // Untuk URL tenant: /app/paud-melati
            $table->enum('institution_type', ['paud', 'pesantren', 'school', 'campus'])->default('paud');
            $table->string('npsn')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('headmaster_name')->nullable();
            $table->string('headmaster_nip')->nullable();

            // Manajemen Sewa & Modul
            $table->json('active_modules')->nullable(); // Contoh: ["rapor_paud"]
            $table->date('subscription_ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
