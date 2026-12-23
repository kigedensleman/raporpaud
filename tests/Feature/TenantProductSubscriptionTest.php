<?php

namespace Tests\Feature;

use App\Models\Catalog\Product;
use App\Models\Catalog\ProductPlan;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Core\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TenantProductSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscription_links_school_product_and_optional_plan_without_price_or_payment_data(): void
    {
        $tenant = $this->makeTenant('subscription-school-a');
        $product = $this->makeProduct('raporpaud');
        $plan = ProductPlan::query()->create([
            'product_id' => $product->id,
            'slug' => 'trial-config',
            'name' => 'Trial configuration',
            'price_amount' => null,
            'trial_days' => 7,
            'is_active' => true,
            'is_public' => true,
        ]);
        $trialStartedAt = Carbon::parse('2026-12-01 00:00:00');
        $trialEndsAt = Carbon::parse('2026-12-08 00:00:00');
        $subscription = TenantProductSubscription::query()->create([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'product_plan_id' => $plan->id,
            'status' => TenantProductSubscription::STATUS_TRIALING,
            'trial_started_at' => $trialStartedAt,
            'trial_ends_at' => $trialEndsAt,
        ]);

        $this->assertTrue($subscription->tenant->is($tenant));
        $this->assertTrue($subscription->product->is($product));
        $this->assertTrue($subscription->productPlan->is($plan));
        $this->assertSame(7, $plan->trial_days);
        $this->assertTrue($subscription->trial_started_at->equalTo($trialStartedAt));
        $this->assertTrue($subscription->trial_ends_at->equalTo($trialEndsAt));
        $this->assertNull($plan->price_amount);
    }

    public function test_subscription_is_unique_per_school_product_but_other_pairs_are_allowed(): void
    {
        $tenantA = $this->makeTenant('subscription-school-b');
        $tenantB = $this->makeTenant('subscription-school-c');
        $productA = $this->makeProduct('product-a');
        $productB = $this->makeProduct('product-b');

        TenantProductSubscription::query()->create([
            'tenant_id' => $tenantA->id,
            'product_id' => $productA->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ]);
        TenantProductSubscription::query()->create([
            'tenant_id' => $tenantA->id,
            'product_id' => $productB->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ]);
        TenantProductSubscription::query()->create([
            'tenant_id' => $tenantB->id,
            'product_id' => $productA->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseCount('tenant_product_subscriptions', 3);
        $this->expectException(QueryException::class);

        TenantProductSubscription::query()->create([
            'tenant_id' => $tenantA->id,
            'product_id' => $productA->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ]);
    }

    public function test_catalog_seeding_does_not_create_school_subscriptions(): void
    {
        $this->seed(\Database\Seeders\SmartRaporCatalogSeeder::class);

        $this->assertDatabaseHas('products', ['slug' => 'raporpaud']);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);
    }

    private function makeTenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => $slug,
            'slug' => $slug,
            'institution_type' => 'paud',
            'is_active' => true,
        ]);
    }

    private function makeProduct(string $slug): Product
    {
        return Product::query()->create([
            'slug' => $slug,
            'name' => $slug,
            'category' => 'reporting',
            'status' => 'active',
            'is_active' => true,
            'is_public' => true,
        ]);
    }
}
