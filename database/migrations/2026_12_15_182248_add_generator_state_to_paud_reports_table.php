<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paud_reports', function (Blueprint $table) {
            $table->json('generator_state')->nullable()->after('p5_photos');
        });
    }

    public function down(): void
    {
        Schema::table('paud_reports', function (Blueprint $table) {
            $table->dropColumn('generator_state');
        });
    }
};
