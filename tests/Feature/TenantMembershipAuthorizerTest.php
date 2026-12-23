<?php

namespace Tests\Feature;

use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use App\Services\TenantMembershipAuthorizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantMembershipAuthorizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_membership_role_overrides_the_legacy_global_role(): void
    {
        $tenant = $this->makeTenant('membership-school-a');
        $user = User::factory()->create([
            'tenant_id' => null,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $authorizer = new TenantMembershipAuthorizer();

        $this->assertSame('teacher', $authorizer->roleFor($user, $tenant));
        $this->assertTrue($authorizer->allows($user, $tenant, ['teacher']));
        $this->assertFalse($authorizer->allows($user, $tenant, ['tenant_admin']));
    }

    public function test_inactive_membership_denies_access_even_if_legacy_tenant_id_matches(): void
    {
        $tenant = $this->makeTenant('membership-school-b');
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => false,
        ]);

        $authorizer = new TenantMembershipAuthorizer();

        $this->assertNull($authorizer->roleFor($user, $tenant));
        $this->assertFalse($authorizer->allows($user, $tenant));
    }

    public function test_legacy_primary_tenant_fallback_works_only_without_a_membership_row(): void
    {
        $tenant = $this->makeTenant('membership-school-c');
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        $authorizer = new TenantMembershipAuthorizer();

        $this->assertSame('tenant_admin', $authorizer->roleFor($user, $tenant));
        $this->assertTrue($authorizer->allows($user, $tenant, ['tenant_admin']));
    }

    public function test_membership_for_one_tenant_does_not_grant_access_to_another(): void
    {
        $tenantA = $this->makeTenant('membership-school-d');
        $tenantB = $this->makeTenant('membership-school-e');
        $user = User::factory()->create([
            'tenant_id' => null,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $tenantA->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $authorizer = new TenantMembershipAuthorizer();

        $this->assertTrue($authorizer->allows($user, $tenantA));
        $this->assertNull($authorizer->roleFor($user, $tenantB));
        $this->assertFalse($authorizer->allows($user, $tenantB));
    }

    private function makeTenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => 'Test School',
            'slug' => $slug,
            'institution_type' => 'paud',
        ]);
    }
}
