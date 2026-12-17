<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('religion')->default('Islam')->after('birth_date');
            $table->integer('child_order')->nullable()->after('religion'); // Anak ke-
            $table->string('father_name')->nullable()->after('parent_name');
            $table->string('mother_name')->nullable()->after('father_name');
            $table->string('father_job')->nullable()->after('parent_phone');
            $table->string('mother_job')->nullable()->after('father_job');
            $table->string('address_street')->nullable()->after('mother_job');
            $table->string('address_village')->nullable()->after('address_street');
            $table->string('address_district')->nullable()->after('address_village');
            $table->string('address_regency')->nullable()->after('address_district');
            $table->string('address_province')->nullable()->after('address_regency');
        });

        Schema::table('paud_learning_objectives', function (Blueprint $table) {
            $table->string('sub_element')->nullable()->after('aspect');
            $table->string('learning_goal')->nullable()->after('sub_element');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'religion', 'child_order', 'father_name', 'mother_name',
                'father_job', 'mother_job', 'address_street', 'address_village',
                'address_district', 'address_regency', 'address_province',
            ]);
        });

        Schema::table('paud_learning_objectives', function (Blueprint $table) {
            $table->dropColumn(['sub_element', 'learning_goal']);
        });
    }
};
