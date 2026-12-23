<?php

namespace App\Services;

use App\Models\Core\Tenant;
use App\Models\User;
use Filament\Facades\Filament;

class FilamentSelectedTenantAccess
{
    public function tenant(): ?Tenant
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Tenant ? $tenant : null;
    }

    public function isSelectedTenantNonDemo(): bool
    {
        $tenant = $this->tenant();

        return $tenant !== null && ! $tenant->isDemoTenant();
    }

    public function role(): ?string
    {
        $user = auth()->user();
        $tenant = $this->tenant();

        if (! $user instanceof User || ! $tenant) {
            return null;
        }

        return app(TenantMembershipAuthorizer::class)->roleFor($user, $tenant);
    }

    public function allows(string ...$roles): bool
    {
        $user = auth()->user();
        $tenant = $this->tenant();

        return $this->allowsFor($user instanceof User ? $user : null, $tenant, ...$roles);
    }

    public function allowsFor(?User $user, ?Tenant $tenant, string ...$roles): bool
    {
        if (! $user || ! $tenant) {
            return false;
        }

        return app(TenantMembershipAuthorizer::class)->allows($user, $tenant, $roles === [] ? null : $roles);
    }
}
