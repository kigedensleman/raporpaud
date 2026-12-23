<?php

namespace Tests\Feature;

use App\Contracts\MemberVerificationDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => str_repeat('a', 32)]);
    }

    public function test_public_registration_creates_only_an_unverified_member_account_and_sends_email_code(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);

        $this->get(route('member.register'))
            ->assertOk()
            ->assertSee('Buat akun Member');

        $this->post(route('member.register.store'), [
            'name' => 'Member Baru',
            'email' => ' NEW-MEMBER@example.test ',
            'password' => 'unique-test-password-123',
            'password_confirmation' => 'unique-test-password-123',
            'channel' => 'email',
        ])->assertRedirect(route('member.schools.create'));

        $member = User::query()->where('email', 'new-member@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($member);
        $this->assertSame('tenant_admin', $member->role);
        $this->assertTrue($member->is_active);
        $this->assertNull($member->member_verified_at);
        $this->assertNull($member->tenant_id);
        $this->assertDatabaseCount('tenant_memberships', 0);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);
        $this->assertSame('email', $delivery->sent[0]['channel']);
        $this->assertSame(6, strlen($delivery->sent[0]['code']));

        $this->post(route('member.verification.confirm'), ['code' => $delivery->sent[0]['code']])
            ->assertRedirect(route('member.schools.create'));
        $this->assertNotNull($member->fresh()->member_verified_at);
    }

    public function test_registration_can_verify_whatsapp_and_normalizes_destination(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);

        $this->post(route('member.register.store'), [
            'name' => 'Member WhatsApp',
            'email' => 'member-whatsapp@example.test',
            'password' => 'unique-test-password-123',
            'password_confirmation' => 'unique-test-password-123',
            'channel' => 'whatsapp',
            'whatsapp_phone' => '081234567890',
        ])->assertRedirect(route('member.schools.create'));

        $member = User::query()->where('email', 'member-whatsapp@example.test')->firstOrFail();
        $this->assertSame('6281234567890', $member->whatsapp_phone);
        $this->assertSame('whatsapp', $delivery->sent[0]['channel']);
        $this->post(route('member.verification.confirm'), ['code' => $delivery->sent[0]['code']])
            ->assertRedirect(route('member.schools.create'));
        $this->assertNotNull($member->fresh()->whatsapp_verified_at);
        $this->assertNull($member->fresh()->email_verified_at);
    }

    public function test_member_can_sign_in_but_teacher_cannot_use_member_login(): void
    {
        $member = $this->makeUser('login-member@example.test', 'tenant_admin');
        $this->post(route('member.login.store'), [
            'email' => $member->email,
            'password' => 'unique-test-password-123',
        ])->assertRedirect(route('member.schools.create'));
        $this->assertAuthenticatedAs($member);

        auth()->logout();
        $teacher = $this->makeUser('login-teacher@example.test', 'teacher');
        $this->post(route('member.login.store'), [
            'email' => $teacher->email,
            'password' => 'unique-test-password-123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email_and_password_mismatch(): void
    {
        $this->makeUser('already-used@example.test', 'tenant_admin');

        $this->from(route('member.register'))
            ->post(route('member.register.store'), [
                'name' => 'Duplicate',
                'email' => 'already-used@example.test',
                'password' => 'unique-test-password-123',
                'password_confirmation' => 'different-password-123',
                'channel' => 'email',
            ])
            ->assertRedirect(route('member.register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::query()->create([
            'name' => 'Auth Member Test',
            'email' => $email,
            'password' => 'unique-test-password-123',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function recordingDelivery(): object
    {
        return new class implements MemberVerificationDelivery {
            public array $sent = [];

            public function send(User $user, string $channel, string $code, int $expiresInMinutes): bool
            {
                $this->sent[] = [
                    'user_id' => $user->id,
                    'channel' => $channel,
                    'code' => $code,
                    'expires_in_minutes' => $expiresInMinutes,
                ];

                return true;
            }
        };
    }
}
