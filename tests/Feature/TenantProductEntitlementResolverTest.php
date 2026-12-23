<?php

namespace Tests\Feature;

use App\Models\Catalog\Product;
use App\Models\Catalog\ProductPlan;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Core\Tenant;
use App\Services\TenantProductEntitlementResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TenantProductEntitlementResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicit_active_school_product_record_overrides_legacy_tenant_expiry(): void
    {
        $tenant = $this->makeTenant('explicit-active-school', Carbon::yesterday());
        $product = $this->makeProduct('raporpaud');
        $this->makeSubscription($tenant, $product, [
            'status' => TenantProductSubscription::STATUS_ACTIVE,
            'current_period_starts_at' => Carbon::now()->subDay(),
            'current_period_ends_at' => Carbon::now()->addDays(10),
        ]);

        $decision = app(TenantProductEntitlementResolver::class)->resolve($tenant, $product);

        $this->assertSame(TenantProductEntitlementResolver::LEVEL_FULL, $decision['level']);
        $this->assertSame(TenantProductEntitlementResolver::SOURCE_PRODUCT_SUBSCRIPTION, $decision['source']);
        $this->assertTrue($decision['can_edit']);
        $this->assertTrue($decision['can_print']);
        $this->assertTrue($decision['can_download']);
    }

    public function test_expired_explicit_period_is_read_only_and_expired_trial_is_read_only(): void
    {
        $tenant = $this->makeTenant('expired-active-school');
        $product = $this->makeProduct('raporpaud');
        $this->makeSubscription($tenant, $product, [
            'status' => TenantProductSubscription::STATUS_ACTIVE,
            'current_period_starts_at' => Carbon::now()->subDays(10),
            'current_period_ends_at' => Carbon::now()->subSecond(),
        ]);

        $resolver = app(TenantProductEntitlementResolver::class);
        $decision = $resolver->resolve($tenant, $product);
        $this->assertSame(TenantProductEntitlementResolver::LEVEL_READ_ONLY, $decision['level']);
        $this->assertTrue($decision['can_view']);
        $this->assertFalse($decision['can_edit']);
        $this->assertFalse($decision['can_print']);
        $this->assertFalse($decision['can_download']);

        $trialTenant = $this->makeTenant('expired-trial-school');
        $trialProduct = $this->makeProduct('raporpaud-trial');
        $this->makeSubscription($trialTenant, $trialProduct, [
            'status' => TenantProductSubscription::STATUS_TRIALING,
            'trial_started_at' => Carbon::now()->subDays(8),
            'trial_ends_at' => Carbon::now()->subSecond(),
        ]);

        $this->assertSame(
            TenantProductEntitlementResolver::LEVEL_READ_ONLY,
            $resolver->resolve($trialTenant, $trialProduct)['level'],
        );
    }

    public function test_trial_is_full_access_only_between_its_recorded_start_and_end(): void
    {
        $tenant = $this->makeTenant('valid-trial-school');
        $product = $this->makeProduct('raporpaud');
        $this->makeSubscription($tenant, $product, [
            'status' => TenantProductSubscription::STATUS_TRIALING,
            'trial_started_at' => Carbon::now()->subMinute(),
            'trial_ends_at' => Carbon::now()->addDays(7),
        ]);

        $decision = app(TenantProductEntitlementResolver::class)->resolve($tenant, $product);

        $this->assertSame(TenantProductEntitlementResolver::LEVEL_FULL, $decision['level']);
        $this->assertTrue($decision['can_edit']);
    }

    public function test_trialing_record_requires_started_and_end_timestamps(): void
    {
        $tenant = $this->makeTenant('incomplete-trial-school');
        $product = $this->makeProduct('raporpaud');
        $this->makeSubscription($tenant, $product, [
            'status' => TenantProductSubscription::STATUS_TRIALING,
            'trial_started_at' => null,
            'trial_ends_at' => null,
        ]);

        $decision = app(TenantProductEntitlementResolver::class)->resolve($tenant, $product);

        $this->assertSame(TenantProductEntitlementResolver::LEVEL_NONE, $decision['level']);
        $this->assertFalse($decision['can_view']);
    }

    public function test_legacy_fallback_is_limited_to_raporpaud_and_expiry_is_read_only(): void
    {
        $resolver = app(TenantProductEntitlementResolver::class);
        $legacyUnlimitedTenant = $this->makeTenant('legacy-unlimited-school', null);
        $raporPaud = $this->makeProduct('raporpaud');

        $this->assertSame(
            TenantProductEntitlementResolver::LEVEL_FULL,
            $resolver->resolve($legacyUnlimitedTenant, $raporPaud)['level'],
        );
        $this->assertSame(
            TenantProductEntitlementResolver::SOURCE_LEGACY_RAPORPAUD,
            $resolver->resolve($legacyUnlimitedTenant, $raporPaud)['source'],
        );

        $legacyActiveTenant = $this->makeTenant('legacy-active-school', Carbon::tomorrow());
        $this->assertSame(
            TenantProductEntitlementResolver::LEVEL_FULL,
            $resolver->resolve($legacyActiveTenant, $raporPaud)['level'],
        );

        $expiredTenant = $this->makeTenant('legacy-expired-school', Carbon::yesterday());
        $this->assertSame(
            TenantProductEntitlementResolver::LEVEL_READ_ONLY,
            $resolver->resolve($expiredTenant, $raporPaud)['level'],
        );

        $otherProduct = $this->makeProduct('another-product');
        $this->assertSame(
            TenantProductEntitlementResolver::LEVEL_NONE,
            $resolver->resolve($legacyUnlimitedTenant, $otherProduct)['level'],
        );
    }

    public function test_non_active_states_inactive_tenant_and_mismatched_plan_fail_closed(): void
    {
        $tenant = $this->makeTenant('suspended-school');
        $product = $this->makeProduct('raporpaud');
        $this->makeSubscription($tenant, $product, [
            'status' => TenantProductSubscription::STATUS_SUSPENDED,
        ]);
        $resolver = app(TenantProductEntitlementResolver::class);
        $this->assertSame(TenantProductEntitlementResolver::LEVEL_NONE, $resolver->resolve($tenant, $product)['level']);

        $inactiveTenant = $this->makeTenant('inactive-school');
        $inactiveTenant->forceFill(['is_active' => false])->save();
        $activeProduct = $this->makeProduct('another-raporpaud');
        $this->makeSubscription($inactiveTenant, $activeProduct, [
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ]);
        $this->assertSame(TenantProductEntitlementResolver::LEVEL_NONE, $resolver->resolve($inactiveTenant, $activeProduct)['level']);

        $mismatchTenant = $this->makeTenant('mismatched-plan-school');
        $productA = $this->makeProduct('product-a');
        $productB = $this->makeProduct('product-b');
        $planB = ProductPlan::query()->create([
            'product_id' => $productB->id,
            'slug' => 'plan-b',
            'name' => 'Plan B',
            'price_amount' => null,
            'trial_days' => 7,
            'is_active' => true,
            'is_public' => true,
        ]);
        $this->makeSubscription($mismatchTenant, $productA, [
            'product_plan_id' => $planB->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ]);
        $this->assertSame(TenantProductEntitlementResolver::LEVEL_NONE, $resolver->resolve($mismatchTenant, $productA)['level']);
    }

    private function makeTenant(string $slug, mixed $subscriptionEndsAt = null): Tenant
    {
        return Tenant::query()->create([
            'name' => $slug,
            'slug' => $slug,
            'institution_type' => 'paud',
            'is_active' => true,
            'subscription_ends_at' => $subscriptionEndsAt,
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

    private function makeSubscription(Tenant $tenant, Product $product, array $attributes): TenantProductSubscription
    {
        return TenantProductSubscription::query()->create(array_merge([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
        ], $attributes));
    }
}
