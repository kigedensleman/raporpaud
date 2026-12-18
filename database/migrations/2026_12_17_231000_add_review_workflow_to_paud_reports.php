<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paud_reports', function (Blueprint $table): void {
            // Allow the review lifecycle while retaining every existing draft/final value.
            $table->string('status', 32)->default('draft')->change();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('paud_reports')
            ->whereIn('status', ['submitted', 'changes_requested'])
            ->update(['status' => 'draft']);

        Schema::table('paud_reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['review_note', 'submitted_at', 'reviewed_at']);
            $table->enum('status', ['draft', 'published'])->default('draft')->change();
        });
    }
};
