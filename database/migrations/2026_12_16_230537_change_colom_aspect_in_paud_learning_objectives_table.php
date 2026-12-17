<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('paud_learning_objectives', function (Blueprint $table) {
            Schema::table('paud_learning_objectives', fn (Blueprint $t) => $t->string('aspect')->change());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paud_learning_objectives', function (Blueprint $table) {
            //
        });
    }
};
