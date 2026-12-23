<?php

namespace App\Services;

use App\Models\Catalog\Product;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Core\Tenant;
use DateTimeInterface;

class TenantProductEntitlementResolver
{
    public const LEVEL_FULL = 'full';
    public const LEVEL_READ_ONLY = 'read_only';
    public const LEVEL_NONE = 'none';

    public const SOURCE_PRODUCT_SUBSCRIPTION = 'product_subscription';
    public const SOURCE_LEGACY_RAPORPAUD = 'legacy_raporpaud';
    public const SOURCE_NONE = 'none';

    /**
     * Resolve access without applying middleware or mutating subscription state.
     * Explicit school-product records win; the legacy tenant-wide date is only
     * a temporary fallback for the existing RaporPAUD product.
     *
     * @return array{level: string, source: string, can_view: bool, can_edit: bool, can_print: bool, can_download: bool}
     */
    public function resolve(Tenant $tenant, Product $product, ?DateTimeInterface $now = null): array
    {
        $now ??= now();

        if (! $tenant->exists || ! $product->exists || ! $tenant->is_active) {
            return $this->decision(self::LEVEL_NONE, self::SOURCE_NONE);
        }

        $subscription = TenantProductSubscription::query()
            ->where('tenant_id', $tenant->getKey())
            ->where('product_id', $product->getKey())
            ->first();

        if (! $subscription) {
            return $this->resolveLegacyFallback($tenant, $product, $now);
        }

        if (! $this->planMatchesProduct($subscription, $product)) {
            return $this->decision(self::LEVEL_NONE, self::SOURCE_PRODUCT_SUBSCRIPTION);
        }

        if ($subscription->status === TenantProductSubscription::STATUS_ACTIVE) {
            if ($subscription->current_period_starts_at?->gt($now)) {
                return $this->decision(self::LEVEL_NONE, self::SOURCE_PRODUCT_SUBSCRIPTION);
            }

            if ($subscription->current_period_ends_at?->lte($now)) {
                return $this->decision(self::LEVEL_READ_ONLY, self::SOURCE_PRODUCT_SUBSCRIPTION);
            }

            return $this->decision(self::LEVEL_FULL, self::SOURCE_PRODUCT_SUBSCRIPTION);
        }

        if ($subscription->status === TenantProductSubscription::STATUS_TRIALING) {
            if (! $subscription->trial_started_at || ! $subscription->trial_ends_at) {
                return $this->decision(self::LEVEL_NONE, self::SOURCE_PRODUCT_SUBSCRIPTION);
            }

            if ($subscription->trial_started_at->gt($now)) {
                return $this->decision(self::LEVEL_NONE, self::SOURCE_PRODUCT_SUBSCRIPTION);
            }

            if ($subscription->trial_ends_at->lte($now)) {
                return $this->decision(self::LEVEL_READ_ONLY, self::SOURCE_PRODUCT_SUBSCRIPTION);
            }

            return $this->decision(self::LEVEL_FULL, self::SOURCE_PRODUCT_SUBSCRIPTION);
        }

        // Suspended, cancelled, and unknown states do not grant product access.
        return $this->decision(self::LEVEL_NONE, self::SOURCE_PRODUCT_SUBSCRIPTION);
    }

    private function resolveLegacyFallback(Tenant $tenant, Product $product, DateTimeInterface $now): array
    {
        if ($product->slug !== 'raporpaud') {
            return $this->decision(self::LEVEL_NONE, self::SOURCE_NONE);
        }

        $legacyEnd = $tenant->subscription_ends_at;
        $legacyIsActive = $legacyEnd === null || $legacyEnd->copy()->endOfDay()->gt($now);

        return $this->decision(
            $legacyIsActive ? self::LEVEL_FULL : self::LEVEL_READ_ONLY,
            self::SOURCE_LEGACY_RAPORPAUD,
        );
    }

    private function planMatchesProduct(TenantProductSubscription $subscription, Product $product): bool
    {
        if ($subscription->product_plan_id === null) {
            return true;
        }

        $subscription->loadMissing('productPlan');

        return $subscription->productPlan !== null
            && (int) $subscription->productPlan->product_id === (int) $product->getKey();
    }

    /** @return array{level: string, source: string, can_view: bool, can_edit: bool, can_print: bool, can_download: bool} */
    private function decision(string $level, string $source): array
    {
        $fullAccess = $level === self::LEVEL_FULL;

        return [
            'level' => $level,
            'source' => $source,
            'can_view' => $level !== self::LEVEL_NONE,
            'can_edit' => $fullAccess,
            'can_print' => $fullAccess,
            'can_download' => $fullAccess,
        ];
    }
}
