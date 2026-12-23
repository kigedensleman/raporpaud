<?php

namespace App\Services;

use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;

class TenantMembershipAuthorizer
{
    /**
     * Resolve the user's active role for one tenant.
     *
     * An explicit membership row takes precedence, including an inactive row.
     * The legacy tenant_id/role pair is used only when no row exists for that
     * user and tenant, so old user-creation paths remain compatible during
     * the migration period.
     */
    public function roleFor(User $user, Tenant $tenant): ?string
    {
        if (! $user->is_active || ! $user->exists || ! $tenant->exists) {
            return null;
        }

        $membership = TenantMembership::query()
            ->where('user_id', $user->getKey())
            ->where('tenant_id', $tenant->getKey())
            ->first();

        if ($membership) {
            return $membership->is_active ? $membership->role : null;
        }

        if ((int) $user->tenant_id !== (int) $tenant->getKey()) {
            return null;
        }

        return is_string($user->role) ? $user->role : null;
    }

    /**
     * Check membership in one tenant, optionally requiring one of its roles.
     * This deliberately does not grant super-admin access; callers keep their
     * existing super-admin policy explicitly.
     *
     * @param array<int, string>|null $roles
     */
    public function allows(User $user, Tenant $tenant, ?array $roles = null): bool
    {
        $role = $this->roleFor($user, $tenant);

        if ($role === null) {
            return false;
        }

        return $roles === null || in_array($role, $roles, true);
    }
}
