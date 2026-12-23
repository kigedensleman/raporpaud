<?php

namespace Tests\Feature;

use App\Models\Catalog\Product;
use App\Models\Catalog\ProductPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartRaporCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_creates_raporpaud_and_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\SmartRaporCatalogSeeder::class);
        $this->seed(\Database\Seeders\SmartRaporCatalogSeeder::class);

        $product = Product::query()->where('slug', 'raporpaud')->firstOrFail();

        $this->assertSame('RaporPAUD', $product->name);
        $this->assertSame('reporting', $product->category);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_public);
        $this->assertSame('/app', $product->app_path);

        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_plans', 1);
        $this->assertDatabaseHas('product_plans', [
            'product_id' => $product->id,
            'slug' => 'trial',
            'trial_days' => 7,
            'price_amount' => null,
            'is_active' => true,
        ]);
    }
}
