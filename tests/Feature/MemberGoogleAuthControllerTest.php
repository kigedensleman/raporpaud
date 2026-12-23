<?php

namespace Tests\Feature;

use App\Models\Core\MemberVerificationChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemberGoogleAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => str_repeat('a', 32)]);
        config(['services.google' => [
            'client_id' => 'test-google-client-id.apps.googleusercontent.com',
            'client_secret' => 'test-google-client-secret',
            'redirect' => 'https://raporpaud.example.test/member/google/callback',
        ]]);
    }

    public function test_google_oauth_uses_state_and_pkce_then_creates_a_verified_member_without_trial(): void
    {
        $this->get(route('member.register'))
            ->assertOk()
            ->assertSee('Lanjutkan dengan Google');

        $this->get(route('member.google.redirect'))
            ->assertRedirect();
        $flow = session('member_google_oauth');
        $this->assertIsArray($flow);
        $this->assertSame(64, strlen($flow['state']));
        $this->assertSame(96, strlen($flow['verifier']));

        $this->fakeGoogleProfile('google-sub-new-member', 'google-new@example.test', true, 'Google Member');
        $this->get(route('member.google.callback', [
            'state' => $flow['state'],
            'code' => 'one-time-google-code',
        ]))->assertRedirect(route('member.schools.create'));

        $member = User::query()->where('email', 'google-new@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($member);
        $this->assertSame('tenant_admin', $member->role);
        $this->assertTrue($member->is_active);
        $this->assertSame('google-sub-new-member', $member->google_id);
        $this->assertNotNull($member->email_verified_at);
        $this->assertNotNull($member->member_verified_at);
        $this->assertSame('email', $member->member_verification_channel);
        $this->assertNull($member->tenant_id);
        $this->assertDatabaseCount('tenant_memberships', 0);
        $this->assertDatabaseCount('member_verification_challenges', 0);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);
    }

    public function test_google_sign_in_links_existing_tenant_admin_by_verified_email_and_consumes_pending_otp(): void
    {
        $member = $this->makeUser('existing-google@example.test', 'tenant_admin');
        $challenge = $member->memberVerificationChallenges()->create([
            'channel' => 'whatsapp',
            'purpose' => 'member_onboarding',
            'destination_hash' => str_repeat('b', 64),
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        $this->startGoogleFlow();
        $this->fakeGoogleProfile('google-sub-existing', 'EXISTING-GOOGLE@example.test', true, 'Existing Account');
        $this->completeGoogleFlow()->assertRedirect(route('member.schools.create'));

        $member->refresh();
        $this->assertAuthenticatedAs($member);
        $this->assertSame('google-sub-existing', $member->google_id);
        $this->assertNotNull($member->member_verified_at);
        $this->assertSame('email', $member->member_verification_channel);
        $this->assertNotNull($challenge->fresh()->consumed_at);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_email_must_be_verified_and_state_must_match(): void
    {
        $this->startGoogleFlow();
        $flow = session('member_google_oauth');
        $this->fakeGoogleProfile('google-sub-unverified', 'unverified@example.test', false, 'Unverified');

        $this->get(route('member.google.callback', [
            'state' => $flow['state'],
            'code' => 'one-time-google-code',
        ]))->assertRedirect(route('member.login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->startGoogleFlow();
        $flow = session('member_google_oauth');
        $this->get(route('member.google.callback', [
            'state' => 'wrong-state',
            'code' => 'one-time-google-code',
        ]))->assertRedirect(route('member.login'))->assertSessionHasErrors('google');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_cannot_convert_or_sign_in_a_teacher_account(): void
    {
        $teacher = $this->makeUser('existing-teacher@example.test', 'teacher');
        $this->startGoogleFlow();
        $this->fakeGoogleProfile('google-sub-teacher', $teacher->email, true, 'Teacher');

        $this->completeGoogleFlow()
            ->assertRedirect(route('member.login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($teacher->fresh()->google_id);
        $this->assertNull($teacher->fresh()->member_verified_at);
        $this->assertDatabaseCount('users', 1);
    }

    private function startGoogleFlow(): void
    {
        $this->get(route('member.google.redirect'))->assertRedirect();
    }

    private function completeGoogleFlow()
    {
        $flow = session('member_google_oauth');

        return $this->get(route('member.google.callback', [
            'state' => $flow['state'],
            'code' => 'one-time-google-code',
        ]));
    }

    private function fakeGoogleProfile(string $subject, string $email, bool $verified, string $name): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'test-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ]),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => $subject,
                'email' => $email,
                'email_verified' => $verified,
                'name' => $name,
            ]),
        ]);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::query()->create([
            'name' => 'Existing Account',
            'email' => $email,
            'password' => 'existing-member-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
