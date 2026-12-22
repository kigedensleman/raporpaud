<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_groups', function (Blueprint $table): void {
            $table->string('dapodik_id', 64)->nullable()->after('id');
            $table->string('dapodik_semester_id', 32)->nullable()->after('dapodik_id');
            $table->unique(
                ['tenant_id', 'academic_period_id', 'dapodik_id'],
                'class_groups_tenant_period_dapodik_unique'
            );
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('dapodik_id', 64)->nullable()->after('id');
            $table->unique(['tenant_id', 'dapodik_id'], 'students_tenant_dapodik_unique');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique('students_tenant_dapodik_unique');
            $table->dropColumn('dapodik_id');
        });

        Schema::table('class_groups', function (Blueprint $table): void {
            $table->dropUnique('class_groups_tenant_period_dapodik_unique');
            $table->dropColumn(['dapodik_id', 'dapodik_semester_id']);
        });
    }
};
