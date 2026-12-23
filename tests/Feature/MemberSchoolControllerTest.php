<?php

namespace Tests\Feature;

use App\Contracts\MemberVerificationDelivery;
use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberSchoolControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => str_repeat('a', 32)]);
    }

    public function test_guest_is_sent_to_existing_app_login_and_teacher_is_denied(): void
    {
        $this->get(route('member.schools.create'))->assertRedirect(route('member.login'));

        $teacher = $this->makeUser('route-teacher@example.test', 'teacher');
        $this->actingAs($teacher)
            ->get(route('member.schools.create'))
            ->assertForbidden();
    }

    public function test_existing_member_can_verify_email_then_register_an_inactive_school(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $member = $this->makeUser('route-member@example.test', 'tenant_admin');
        $this->actingAs($member);

        $this->get(route('member.schools.create'))
            ->assertOk()
            ->assertSee('Verifikasi kontak Member');

        $this->post(route('member.verification.request'), ['channel' => 'email'])
            ->assertRedirect(route('member.schools.create'));
        $code = $delivery->sent[0]['code'];
        $this->post(route('member.verification.confirm'), ['code' => $code])
            ->assertRedirect(route('member.schools.create'));
        $this->assertNotNull($member->fresh()->member_verified_at);

        $this->post(route('member.schools.store'), [
            'name' => 'PAUD Melur',
            'slug' => 'paud-melur',
            'npsn' => '00991234',
            'institution_type' => 'paud',
            'is_active' => true,
            'subscription_ends_at' => '2099-12-31',
        ])->assertRedirect(route('member.schools.create'));

        $tenant = Tenant::query()->where('npsn', '00991234')->firstOrFail();
        $this->assertSame('paud-melur', $tenant->slug);
        $this->assertFalse($tenant->is_active);
        $this->assertNull($tenant->subscription_ends_at);
        $this->assertDatabaseHas('tenant_memberships', [
            'user_id' => $member->id,
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => 1,
        ]);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);
    }

    public function test_whatsapp_number_is_normalized_before_code_request(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $member = $this->makeUser('route-whatsapp@example.test', 'tenant_admin');
        $this->actingAs($member)
            ->post(route('member.verification.request'), [
                'channel' => 'whatsapp',
                'whatsapp_phone' => '081234567890',
            ])
            ->assertRedirect(route('member.schools.create'));

        $this->assertSame('6281234567890', $member->fresh()->whatsapp_phone);
        $this->assertSame('whatsapp', $delivery->sent[0]['channel']);
        $this->assertDatabaseHas('member_verification_challenges', [
            'user_id' => $member->id,
            'channel' => 'whatsapp',
            'purpose' => 'member_onboarding',
        ]);
    }

    public function test_changing_pending_whatsapp_contact_consumes_old_challenge(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $member = $this->makeUser('route-change-phone@example.test', 'tenant_admin');
        $this->actingAs($member);

        $this->post(route('member.verification.request'), [
            'channel' => 'whatsapp',
            'whatsapp_phone' => '081111111111',
        ])->assertRedirect(route('member.schools.create'));
        $oldChallengeId = $member->memberVerificationChallenges()->firstOrFail()->id;

        $this->post(route('member.verification.request'), [
            'channel' => 'whatsapp',
            'whatsapp_phone' => '081222222222',
        ])->assertRedirect(route('member.schools.create'));

        $oldChallenge = $member->memberVerificationChallenges()->findOrFail($oldChallengeId);
        $this->assertNotNull($oldChallenge->consumed_at);
        $this->assertSame('6281222222222', $member->fresh()->whatsapp_phone);
        $this->assertSame(2, count($delivery->sent));
        $this->assertFalse(app(\App\Services\MemberVerificationService::class)
            ->verifyCode($member->fresh(), 'whatsapp', $delivery->sent[0]['code']));
    }

    public function test_unverified_member_cannot_register_school_and_member_cannot_see_other_users_school(): void
    {
        $member = $this->makeUser('route-unverified@example.test', 'tenant_admin');
        $other = $this->makeUser('route-other@example.test', 'tenant_admin');
        $otherSchool = Tenant::query()->create([
            'name' => 'Private School Name',
            'slug' => 'private-school-name',
            'institution_type' => 'paud',
            'npsn' => '12349876',
            'is_active' => false,
        ]);
        TenantMembership::query()->create([
            'user_id' => $other->id,
            'tenant_id' => $otherSchool->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $this->actingAs($member)
            ->post(route('member.schools.store'), [
                'name' => 'Should Not Exist',
                'slug' => 'should-not-exist',
                'npsn' => '76543210',
            ])
            ->assertRedirect(route('member.schools.create'))
            ->assertSessionHasErrors('member');

        $this->get(route('member.schools.create'))
            ->assertOk()
            ->assertDontSee('Private School Name');
        $this->assertDatabaseMissing('tenants', ['npsn' => '76543210']);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::query()->create([
            'name' => 'Route Member Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function recordingDelivery(bool $result = true): object
    {
        return new class($result) implements MemberVerificationDelivery {
            public array $sent = [];

            public function __construct(private readonly bool $result) {}

            public function send(User $user, string $channel, string $code, int $expiresInMinutes): bool
            {
                $this->sent[] = [
                    'user_id' => $user->id,
                    'channel' => $channel,
                    'code' => $code,
                    'expires_in_minutes' => $expiresInMinutes,
                ];

                return $this->result;
            }
        };
    }
}
