<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_product_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_plan_id')->nullable()->constrained('product_plans')->restrictOnDelete();
            $table->string('status', 24);
            $table->timestamp('trial_started_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamps();

            // One current entitlement record per school and product. No history or payment ledger here.
            $table->unique(['tenant_id', 'product_id'], 'tenant_product_subscriptions_tenant_product_unique');
            $table->index(['tenant_id', 'status'], 'tenant_product_subscriptions_tenant_status_index');
            $table->index(['product_id', 'status'], 'tenant_product_subscriptions_product_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_product_subscriptions');
    }
};
