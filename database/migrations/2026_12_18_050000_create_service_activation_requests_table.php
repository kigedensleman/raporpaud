<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_activation_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('status', 24)->default('pending_review');
            $table->timestamps();

            $table->index(['status', 'created_at'], 'service_activation_requests_status_created_index');
            $table->index(['tenant_id', 'product_id', 'status'], 'service_activation_requests_tenant_product_status_index');
            $table->index(['requested_by_user_id', 'created_at'], 'service_activation_requests_member_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_activation_requests');
    }
};
