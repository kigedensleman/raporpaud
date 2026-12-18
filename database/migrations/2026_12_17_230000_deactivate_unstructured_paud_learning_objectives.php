<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('paud_learning_objectives')
            ->where(function ($query) {
                $query->whereNull('sub_element')->orWhere('sub_element', '');
            })
            ->where(function ($query) {
                $query->whereNull('learning_goal')->orWhere('learning_goal', '');
            })
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Deliberately do not reactivate these rows on rollback: some may have
        // been inactive before this cleanup, and enabling them again would
        // restore ungrouped indicators to the report form and printed ATP.
    }
};
