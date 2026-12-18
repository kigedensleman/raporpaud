<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->string('parent_phone_normalized', 16)->nullable()->after('parent_phone');
            $table->index(['tenant_id', 'parent_phone_normalized'], 'students_tenant_parent_phone_normalized_index');
        });

        DB::table('students')->whereNotNull('parent_phone')->orderBy('id')->chunkById(500, function ($students): void {
            foreach ($students as $student) {
                $digits = preg_replace('/\D+/', '', trim((string) $student->parent_phone)) ?? '';
                if (str_starts_with($digits, '00')) {
                    $digits = substr($digits, 2);
                }
                if (str_starts_with($digits, '0')) {
                    $digits = '62' . substr($digits, 1);
                } elseif (str_starts_with($digits, '8')) {
                    $digits = '62' . $digits;
                }

                $normalized = preg_match('/^62[0-9]{8,13}$/', $digits) ? $digits : null;
                DB::table('students')->where('id', $student->id)->update(['parent_phone_normalized' => $normalized]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('students_tenant_parent_phone_normalized_index');
            $table->dropColumn('parent_phone_normalized');
        });
    }
};
