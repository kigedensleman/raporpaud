<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('role', 32);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'tenant_id'], 'tenant_memberships_user_tenant_unique');
            $table->index(['tenant_id', 'role', 'is_active'], 'tenant_memberships_tenant_role_active_index');
            $table->index(['user_id', 'is_active'], 'tenant_memberships_user_active_index');
        });

        DB::table('users')
            ->whereNotNull('tenant_id')
            ->whereIn('role', ['tenant_admin', 'teacher'])
            ->select(['id', 'tenant_id', 'role', 'is_active'])
            ->chunkById(500, function ($users): void {
                $memberships = $users->map(function (object $user): array {
                    return [
                        'user_id' => $user->id,
                        'tenant_id' => $user->tenant_id,
                        'role' => $user->role,
                        'is_active' => (bool) $user->is_active,
                        // Legacy users.tenant_id does not record when this relationship began.
                        'created_at' => null,
                        'updated_at' => null,
                    ];
                })->all();

                if ($memberships !== []) {
                    DB::table('tenant_memberships')->insert($memberships);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_memberships');
    }
};
