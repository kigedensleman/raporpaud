<?php

namespace Tests\Feature;

use App\Contracts\MemberVerificationDelivery;
use App\Models\Core\MemberVerificationChallenge;
use App\Models\User;
use App\Services\MemberVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberVerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'test-member-verification-key']);
    }

    public function test_email_code_is_hashed_single_use_and_marks_only_member_contact_verified(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('email-flow@example.test');
        $service = app(MemberVerificationService::class);

        $this->assertTrue($service->requestCode($user, 'email'));
        $this->assertSame('email', $user->fresh()->member_verification_channel);
        $challenge = MemberVerificationChallenge::query()->where('user_id', $user->id)->firstOrFail();
        $code = $delivery->sent[0]['code'];

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        $this->assertNotSame($code, $challenge->code_hash);
        $this->assertTrue(Hash::check($code, $challenge->code_hash));
        $this->assertSame(64, strlen($challenge->destination_hash));
        $this->assertNotSame('email-flow@example.test', $challenge->destination_hash);
        $this->assertTrue($service->verifyCode($user, 'email', $code));

        $verified = $user->fresh();
        $this->assertNotNull($verified->email_verified_at);
        $this->assertNotNull($verified->member_verified_at);
        $this->assertNull($verified->whatsapp_verified_at);
        $this->assertNotNull($challenge->fresh()->consumed_at);
        $this->assertFalse($service->verifyCode($user, 'email', $code));
        $this->assertDatabaseCount('tenants', 0);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);
    }

    public function test_whatsapp_code_uses_normalized_contact_and_contact_change_invalidates_challenge(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('whatsapp-flow@example.test', '081234567890');
        $service = app(MemberVerificationService::class);

        $this->assertTrue($service->requestCode($user, 'whatsapp'));
        $user->refresh();
        $this->assertSame('6281234567890', $user->whatsapp_phone);

        $challenge = MemberVerificationChallenge::query()->where('user_id', $user->id)->firstOrFail();
        $user->forceFill(['whatsapp_phone' => '6281398765432'])->save();
        $this->assertFalse($service->verifyCode($user, 'whatsapp', $delivery->sent[0]['code']));
        $this->assertNotNull($challenge->fresh()->consumed_at);
        $this->assertNull($user->fresh()->member_verified_at);
    }

    public function test_five_wrong_attempts_consume_the_challenge_and_correct_code_cannot_be_replayed(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('attempts@example.test');
        $service = app(MemberVerificationService::class);

        $this->assertTrue($service->requestCode($user, 'email'));
        $code = $delivery->sent[0]['code'];
        $wrongCode = $code === '000000' ? '000001' : '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->assertFalse($service->verifyCode($user, 'email', $wrongCode));
        }

        $challenge = MemberVerificationChallenge::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(5, $challenge->attempts);
        $this->assertNotNull($challenge->consumed_at);
        $this->assertFalse($service->verifyCode($user, 'email', $code));
        $this->assertNull($user->fresh()->member_verified_at);
    }

    public function test_expired_code_is_rejected_and_marked_consumed(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('expired-code@example.test');
        $service = app(MemberVerificationService::class);

        $this->assertTrue($service->requestCode($user, 'email'));
        $challenge = MemberVerificationChallenge::query()->where('user_id', $user->id)->firstOrFail();
        $this->travel(301)->seconds();

        $this->assertFalse($service->verifyCode($user, 'email', $delivery->sent[0]['code']));
        $this->assertNotNull($challenge->fresh()->consumed_at);
        $this->assertNull($user->fresh()->member_verified_at);
    }

    public function test_resend_cooldown_and_hourly_send_limit_are_enforced(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('throttle@example.test');
        $service = app(MemberVerificationService::class);

        $this->assertTrue($service->requestCode($user, 'email'));
        $this->assertFalse($service->requestCode($user, 'email'));

        for ($send = 1; $send < 5; $send++) {
            $this->travel(61)->seconds();
            $this->assertTrue($service->requestCode($user, 'email'));
        }

        $this->travel(61)->seconds();
        $this->assertFalse($service->requestCode($user, 'email'));
        $this->assertCount(5, $delivery->sent);
    }

    public function test_failed_delivery_does_not_leave_a_usable_challenge_or_verified_state(): void
    {
        $delivery = $this->recordingDelivery(false);
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('delivery-failure@example.test');
        $service = app(MemberVerificationService::class);

        $this->assertFalse($service->requestCode($user, 'email'));
        $this->assertDatabaseCount('member_verification_challenges', 0);
        $this->assertNull($user->fresh()->member_verification_channel);
        $this->assertNull($user->fresh()->member_verified_at);
    }

    public function test_missing_application_key_fails_closed_without_sending_or_storing_a_challenge(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $user = $this->makeMember('missing-key@example.test');
        config(['app.key' => '']);
        $service = app(MemberVerificationService::class);

        $this->assertFalse($service->requestCode($user, 'email'));
        $this->assertCount(0, $delivery->sent);
        $this->assertDatabaseCount('member_verification_challenges', 0);
    }

    public function test_only_active_tenant_admin_members_can_request_a_code(): void
    {
        $delivery = $this->recordingDelivery();
        $this->app->instance(MemberVerificationDelivery::class, $delivery);
        $teacher = $this->makeMember('teacher-role@example.test');
        $teacher->forceFill(['role' => 'teacher'])->save();
        $service = app(MemberVerificationService::class);

        $this->assertFalse($service->requestCode($teacher, 'email'));
        $this->assertCount(0, $delivery->sent);
        $this->assertDatabaseCount('member_verification_challenges', 0);
    }

    private function makeMember(string $email, ?string $whatsapp = null): User
    {
        return User::query()->create([
            'name' => 'Member Verification Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'tenant_admin',
            'is_active' => true,
            'whatsapp_phone' => $whatsapp,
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
