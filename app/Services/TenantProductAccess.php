<?php

namespace App\Services;

use App\Models\Catalog\Product;
use App\Models\Core\Tenant;
use Filament\Facades\Filament;

class TenantProductAccess
{
    public const PRODUCT_SLUG = 'raporpaud';

    public function resolve(?Tenant $tenant): array
    {
        if (! $tenant) {
            return $this->none();
        }

        $cacheKey = 'raporpaud.entitlement.' . $tenant->getKey();
        $request = request();
        if ($request->attributes->has($cacheKey)) {
            return $request->attributes->get($cacheKey);
        }

        $product = Product::query()->where('slug', self::PRODUCT_SLUG)->first();
        $decision = $product
            ? app(TenantProductEntitlementResolver::class)->resolve($tenant, $product)
            : $this->none();

        $request->attributes->set($cacheKey, $decision);

        return $decision;
    }

    public function canView(?Tenant $tenant): bool
    {
        return $this->resolve($tenant)['can_view'];
    }

    public function canEdit(?Tenant $tenant): bool
    {
        return $this->resolve($tenant)['can_edit'];
    }

    public function canPrint(?Tenant $tenant): bool
    {
        return $this->resolve($tenant)['can_print'];
    }

    public function canDownload(?Tenant $tenant): bool
    {
        return $this->resolve($tenant)['can_download'];
    }

    public function canViewSelectedTenant(): bool
    {
        $tenant = Filament::getTenant();

        return $this->canView($tenant instanceof Tenant ? $tenant : null);
    }

    public function canEditSelectedTenant(): bool
    {
        $tenant = Filament::getTenant();

        return $this->canEdit($tenant instanceof Tenant ? $tenant : null);
    }

    public function isSelectedTenantReadOnly(): bool
    {
        $tenant = Filament::getTenant();

        return $this->resolve($tenant instanceof Tenant ? $tenant : null)['level']
            === TenantProductEntitlementResolver::LEVEL_READ_ONLY;
    }

    public function abortUnlessCanView(?Tenant $tenant): void
    {
        abort_unless($this->canView($tenant), 403, 'Masa aktif RaporPAUD telah berakhir dan akses lihat tidak tersedia.');
    }

    public function abortUnlessCanEdit(?Tenant $tenant): void
    {
        abort_unless($this->canEdit($tenant), 403, 'Masa aktif RaporPAUD telah berakhir. Perubahan data tidak diizinkan.');
    }

    public function abortUnlessCanPrint(?Tenant $tenant): void
    {
        abort_unless($this->canPrint($tenant), 403, 'Masa aktif RaporPAUD telah berakhir. Cetak rapor tidak diizinkan.');
    }

    public function abortUnlessCanDownload(?Tenant $tenant): void
    {
        abort_unless($this->canDownload($tenant), 403, 'Masa aktif RaporPAUD telah berakhir. Unduhan tidak diizinkan.');
    }

    private function none(): array
    {
        return [
            'level' => TenantProductEntitlementResolver::LEVEL_NONE,
            'source' => TenantProductEntitlementResolver::SOURCE_NONE,
            'can_view' => false,
            'can_edit' => false,
            'can_print' => false,
            'can_download' => false,
        ];
    }
}
