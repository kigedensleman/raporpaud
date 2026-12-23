<?php

namespace Tests\Feature;

use App\Models\Catalog\Product;
use App\Models\Core\ServiceActivationRequest;
use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => str_repeat('a', 32)]);
    }

    public function test_verified_member_can_request_public_product_for_own_inactive_school_without_activation_or_subscription(): void
    {
        $member = $this->makeMember('service-owner@example.test');
        $school = $this->makeSchool('service-school', '12345678', $member);
        $product = $this->makeProduct();

        $this->actingAs($member)
            ->get(route('member.services.index'))
            ->assertOk()
            ->assertSee('RaporPAUD')
            ->assertSee('Ajukan layanan');

        $this->post(route('member.service-requests.store'), [
            'tenant_id' => $school->id,
            'product_id' => $product->id,
        ])->assertRedirect(route('member.services.index'));

        $this->assertDatabaseHas('service_activation_requests', [
            'requested_by_user_id' => $member->id,
            'tenant_id' => $school->id,
            'product_id' => $product->id,
            'status' => 'pending_review',
        ]);
        $this->assertFalse($school->fresh()->is_active);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);

        $this->get(route('member.services.index'))
            ->assertOk()
            ->assertSee('Menunggu peninjauan operator');
    }

    public function test_duplicate_pending_request_is_blocked_and_other_members_school_is_not_requestable(): void
    {
        $member = $this->makeMember('service-one@example.test');
        $other = $this->makeMember('service-two@example.test');
        $school = $this->makeSchool('other-service-school', '87654321', $other);
        $product = $this->makeProduct();

        $this->actingAs($member)
            ->post(route('member.service-requests.store'), [
                'tenant_id' => $school->id,
                'product_id' => $product->id,
            ])
            ->assertSessionHasErrors('tenant_id');
        $this->assertDatabaseCount('service_activation_requests', 0);

        $ownedSchool = $this->makeSchool('owned-service-school', '12349876', $member);
        $this->post(route('member.service-requests.store'), [
            'tenant_id' => $ownedSchool->id,
            'product_id' => $product->id,
        ])->assertRedirect(route('member.services.index'));

        $this->post(route('member.service-requests.store'), [
            'tenant_id' => $ownedSchool->id,
            'product_id' => $product->id,
        ])->assertSessionHasErrors('product_id');
        $this->assertDatabaseCount('service_activation_requests', 1);
    }

    public function test_unverified_member_and_teacher_cannot_submit_service_request(): void
    {
        $member = $this->makeMember('service-unverified@example.test', false);
        $school = $this->makeSchool('unverified-service-school', '09876543', $member);
        $product = $this->makeProduct();

        $this->actingAs($member)
            ->get(route('member.services.index'))
            ->assertRedirect(route('member.schools.create'));
        $this->post(route('member.service-requests.store'), [
            'tenant_id' => $school->id,
            'product_id' => $product->id,
        ])->assertRedirect(route('member.schools.create'));
        $this->assertDatabaseCount('service_activation_requests', 0);

        $teacher = User::query()->create([
            'name' => 'Teacher',
            'email' => 'service-teacher@example.test',
            'password' => 'test-password',
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $this->actingAs($teacher)->get(route('member.services.index'))->assertForbidden();
    }

    public function test_unpublished_product_and_existing_entitlement_cannot_be_requested(): void
    {
        $member = $this->makeMember('service-eligibility@example.test');
        $school = $this->makeSchool('eligibility-school', '23456789', $member);
        $hiddenProduct = $this->makeProduct(['is_public' => false]);

        $this->actingAs($member)
            ->post(route('member.service-requests.store'), [
                'tenant_id' => $school->id,
                'product_id' => $hiddenProduct->id,
            ])->assertSessionHasErrors('product_id');

        $product = $this->makeProduct(['slug' => 'raporpaud-second', 'name' => 'RaporPAUD Second']);
        \App\Models\Catalog\TenantProductSubscription::query()->create([
            'tenant_id' => $school->id,
            'product_id' => $product->id,
            'status' => 'active',
        ]);

        $this->post(route('member.service-requests.store'), [
            'tenant_id' => $school->id,
            'product_id' => $product->id,
        ])->assertSessionHasErrors('product_id');
        $this->assertDatabaseCount('service_activation_requests', 0);
    }

    public function test_only_super_admin_can_view_operator_request_queue(): void
    {
        $member = $this->makeMember('service-queue-member@example.test');
        $school = $this->makeSchool('queue-school', '34567890', $member);
        $product = $this->makeProduct();
        ServiceActivationRequest::query()->create([
            'requested_by_user_id' => $member->id,
            'tenant_id' => $school->id,
            'product_id' => $product->id,
            'status' => 'pending_review',
        ]);

        $this->get(route('operator.service-requests.index'))->assertRedirect('/admin/login');
        $this->actingAs($member)->get(route('operator.service-requests.index'))->assertForbidden();

        $admin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'service-superadmin@example.test',
            'password' => 'test-password',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->get(route('operator.service-requests.index'))
            ->assertOk()
            ->assertSee('Permintaan Layanan')
            ->assertSee('queue-school')
            ->assertSee('service-queue-member@example.test')
            ->assertSee('RaporPAUD');
    }

    private function makeMember(string $email, bool $verified = true): User
    {
        return User::query()->create([
            'name' => 'Member Request Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'tenant_admin',
            'is_active' => true,
            'member_verified_at' => $verified ? now() : null,
            'member_verification_channel' => $verified ? 'email' : null,
        ]);
    }

    private function makeSchool(string $slug, string $npsn, User $member): Tenant
    {
        $school = Tenant::query()->create([
            'name' => 'School ' . $slug,
            'slug' => $slug,
            'institution_type' => 'paud',
            'npsn' => $npsn,
            'is_active' => false,
        ]);
        TenantMembership::query()->create([
            'user_id' => $member->id,
            'tenant_id' => $school->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        return $school;
    }

    private function makeProduct(array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'slug' => 'raporpaud',
            'name' => 'RaporPAUD',
            'category' => 'reporting',
            'tagline' => 'Layanan rapor PAUD',
            'description' => 'Pengajuan layanan RaporPAUD.',
            'status' => 'active',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 10,
        ], $overrides));
    }
}
