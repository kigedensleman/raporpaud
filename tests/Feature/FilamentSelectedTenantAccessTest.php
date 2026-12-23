<?php

namespace Tests\Feature;

use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentSelectedTenantAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_tenant_role_uses_that_tenants_active_membership(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Selected School',
            'slug' => 'selected-school',
            'institution_type' => 'paud',
        ]);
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

        $this->actingAs($user);
        Filament::shouldReceive('getTenant')->andReturn($tenant);

        $access = app(FilamentSelectedTenantAccess::class);

        $this->assertSame('teacher', $access->role());
        $this->assertTrue($access->allows('teacher'));
        $this->assertFalse($access->allows('tenant_admin'));
    }

    public function test_demo_selected_tenant_disables_tenant_delete_guard(): void
    {
        $tenant = $this->makeTenant(Tenant::DEMO_TENANT_SLUG);
        Filament::shouldReceive('getTenant')->andReturn($tenant);

        $this->assertFalse(app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo());
    }

    public function test_regular_selected_tenant_allows_non_demo_delete_guard(): void
    {
        $tenant = $this->makeTenant('regular-school');
        Filament::shouldReceive('getTenant')->andReturn($tenant);

        $this->assertTrue(app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo());
    }

    public function test_access_fails_closed_without_a_selected_tenant(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));
        Filament::shouldReceive('getTenant')->andReturn(null);

        $access = app(FilamentSelectedTenantAccess::class);

        $this->assertNull($access->role());
        $this->assertFalse($access->allows('tenant_admin', 'teacher'));
        $this->assertFalse($access->isSelectedTenantNonDemo());
    }

    private function makeTenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => 'Demo Guard School',
            'slug' => $slug,
            'institution_type' => 'paud',
        ]);
    }
}
