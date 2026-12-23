<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('category', 40)->default('reporting');
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 24)->default('draft');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_public')->default(false);
            $table->string('app_path', 160)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_public', 'sort_order'], 'products_catalog_order_index');
        });

        Schema::create('product_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('slug', 80);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_amount')->nullable();
            $table->char('currency', 3)->default('IDR');
            $table->string('billing_interval', 24)->nullable();
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_public')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'slug'], 'product_plans_product_slug_unique');
            $table->index(['product_id', 'is_active', 'is_public'], 'product_plans_catalog_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_plans');
        Schema::dropIfExists('products');
    }
};
