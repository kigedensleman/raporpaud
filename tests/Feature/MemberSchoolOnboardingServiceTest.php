<?php

namespace Tests\Feature;

use App\Models\Catalog\Product;
use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use App\Services\MemberSchoolOnboardingService;
use App\Services\TenantProductEntitlementResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MemberSchoolOnboardingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_preview_is_generated_from_school_name_and_remains_an_editable_input(): void
    {
        $service = app(MemberSchoolOnboardingService::class);

        $this->assertSame('paud-melati-indah', $service->suggestSlug(' PAUD Melati Indah '));
        $this->assertSame('custom-slug', $service->createSchool(
            $this->makeVerifiedMember('slug-preview@example.test'),
            ['name' => 'PAUD Melati Indah', 'slug' => 'custom-slug', 'npsn' => '99887766'],
        )->slug);
    }

    public function test_verified_member_can_create_inactive_school_and_owner_membership_without_trial(): void
    {
        $member = $this->makeVerifiedMember('school-owner@example.test');
        $tenant = app(MemberSchoolOnboardingService::class)->createSchool($member, [
            'name' => 'PAUD Melati Indah',
            'slug' => 'paud-melati-indah',
            'npsn' => '00123456',
        ]);

        $this->assertSame('00123456', $tenant->npsn);
        $this->assertFalse($tenant->is_active);
        $this->assertSame('paud', $tenant->institution_type);
        $this->assertDatabaseHas('tenant_memberships', [
            'user_id' => $member->id,
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => 1,
        ]);
        $this->assertNull($member->fresh()->tenant_id);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);
        $this->assertSame(TenantProductEntitlementResolver::LEVEL_NONE, $this->raporPaudEntitlement($tenant)['level']);
        $this->assertFalse($member->canAccessTenant($tenant));
    }

    public function test_verified_member_can_register_multiple_schools_without_overwriting_legacy_primary_tenant(): void
    {
        $member = $this->makeVerifiedMember('multi-school@example.test');
        $originalTenant = $this->makeTenant('existing-school', '87654321');
        $member->forceFill(['tenant_id' => $originalTenant->id])->save();

        $service = app(MemberSchoolOnboardingService::class);
        $schoolA = $service->createSchool($member, [
            'name' => 'PAUD Seroja',
            'slug' => 'paud-seroja',
            'npsn' => '12345678',
        ]);
        $schoolB = $service->createSchool($member->fresh(), [
            'name' => 'PAUD Anggrek',
            'slug' => 'paud-anggrek',
            'npsn' => '23456789',
        ]);

        $this->assertSame($originalTenant->id, $member->fresh()->tenant_id);
        $this->assertDatabaseHas('tenant_memberships', [
            'user_id' => $member->id,
            'tenant_id' => $schoolA->id,
            'role' => 'tenant_admin',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('tenant_memberships', [
            'user_id' => $member->id,
            'tenant_id' => $schoolB->id,
            'role' => 'tenant_admin',
            'is_active' => 1,
        ]);
        $this->assertSame(2, TenantMembership::query()->where('user_id', $member->id)->where('tenant_id', '!=', $originalTenant->id)->count());
    }

    public function test_unverified_inactive_and_teacher_users_cannot_create_school(): void
    {
        $service = app(MemberSchoolOnboardingService::class);
        $unverified = $this->makeMember('unverified-school@example.test');
        $inactive = $this->makeVerifiedMember('inactive-school@example.test', false);
        $teacher = $this->makeVerifiedMember('teacher-school@example.test');
        $teacher->forceFill(['role' => 'teacher'])->save();

        foreach ([$unverified, $inactive, $teacher] as $member) {
            try {
                $service->createSchool($member, $this->validPayload('blocked-' . $member->id, '1' . str_pad((string) $member->id, 7, '0', STR_PAD_LEFT)));
                $this->fail('Expected an unverified/non-member account to be rejected.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('tenants', 0);
            }
        }
    }

    public function test_npsn_format_slug_rules_and_uniqueness_are_enforced(): void
    {
        $member = $this->makeVerifiedMember('validation-school@example.test');
        $service = app(MemberSchoolOnboardingService::class);

        foreach ([
            ['name' => 'Bad NPSN', 'slug' => 'bad-npsn', 'npsn' => '1234567'],
            ['name' => 'Letters NPSN', 'slug' => 'letters-npsn', 'npsn' => '12A45678'],
            ['name' => 'Reserved Slug', 'slug' => 'admin', 'npsn' => '12345678'],
            ['name' => 'Bad Slug', 'slug' => '-bad-slug', 'npsn' => '12345678'],
        ] as $payload) {
            try {
                $service->createSchool($member, $payload);
                $this->fail('Expected invalid school input to be rejected.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('tenants', 0);
            }
        }

        $this->makeTenant('already-registered', '76543210');
        try {
            $service->createSchool($member, [
                'name' => 'Duplicate NPSN',
                'slug' => 'duplicate-npsn-school',
                'npsn' => '76543210',
            ]);
            $this->fail('Expected duplicate NPSN to be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('tenants', 1);
            $this->assertDatabaseCount('tenant_memberships', 0);
        }
    }

    public function test_duplicate_slug_is_rejected_without_creating_membership(): void
    {
        $member = $this->makeVerifiedMember('duplicate-slug@example.test');
        $this->makeTenant('paud-existing-slug', '87654321');

        try {
            app(MemberSchoolOnboardingService::class)->createSchool($member, [
                'name' => 'Another School',
                'slug' => 'paud-existing-slug',
                'npsn' => '12345678',
            ]);
            $this->fail('Expected duplicate slug to be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('tenants', 1);
            $this->assertDatabaseCount('tenant_memberships', 0);
        }
    }

    private function makeMember(string $email, bool $active = true): User
    {
        return User::query()->create([
            'name' => 'Onboarding Member',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'tenant_admin',
            'is_active' => $active,
        ]);
    }

    private function makeVerifiedMember(string $email, bool $active = true): User
    {
        $member = $this->makeMember($email, $active);
        $member->forceFill([
            'member_verification_channel' => 'email',
            'member_verified_at' => now(),
            'email_verified_at' => now(),
        ])->save();

        return $member->fresh();
    }

    private function validPayload(string $slug, string $npsn): array
    {
        return [
            'name' => 'Valid School',
            'slug' => $slug,
            'npsn' => $npsn,
        ];
    }

    private function makeTenant(string $slug, string $npsn): Tenant
    {
        return Tenant::query()->create([
            'name' => $slug,
            'slug' => $slug,
            'institution_type' => 'paud',
            'npsn' => $npsn,
            'is_active' => true,
        ]);
    }

    private function raporPaudEntitlement(Tenant $tenant): array
    {
        $product = Product::query()->create([
            'slug' => 'raporpaud',
            'name' => 'RaporPAUD',
            'category' => 'reporting',
            'status' => 'active',
            'is_active' => true,
            'is_public' => true,
        ]);

        return app(TenantProductEntitlementResolver::class)->resolve($tenant, $product);
    }
}
