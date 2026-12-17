<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nullable agar Super Admin (Anda) tidak terikat pada satu sekolah tertentu
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->cascadeOnDelete();
            $table->string('role')->default('teacher')->after('password'); // super_admin, tenant_admin, teacher
            $table->string('nip')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('nip');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn(['tenant_id', 'role', 'nip', 'is_active']);
        });
    }
};
