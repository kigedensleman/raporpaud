<?php

namespace Tests\Feature;

use App\Models\Core\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MemberVerificationChallengeSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_contact_and_challenge_schema_is_additive_and_does_not_create_trials(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'whatsapp_phone',
            'whatsapp_verified_at',
            'member_verification_channel',
            'member_verified_at',
        ]));
        $this->assertTrue(Schema::hasColumns('member_verification_challenges', [
            'user_id',
            'channel',
            'purpose',
            'destination_hash',
            'code_hash',
            'attempts',
            'expires_at',
            'consumed_at',
            'last_sent_at',
        ]));

        $user = User::query()->create([
            'name' => 'Member Schema Test',
            'email' => 'member-schema@example.test',
            'password' => 'test-password',
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $codeHash = hash('sha256', 'test-only-sample-code');
        $challenge = $user->memberVerificationChallenges()->create([
            'channel' => 'email',
            'purpose' => 'member_onboarding',
            'destination_hash' => str_repeat('a', 64),
            'code_hash' => $codeHash,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        $this->assertTrue($challenge->user->is($user));
        $this->assertDatabaseHas('member_verification_challenges', [
            'id' => $challenge->id,
            'user_id' => $user->id,
            'code_hash' => $codeHash,
        ]);
        $this->assertDatabaseCount('tenant_product_subscriptions', 0);

        $user->delete();

        $this->assertDatabaseMissing('member_verification_challenges', ['id' => $challenge->id]);
    }

    public function test_existing_npsn_constraint_rejects_duplicates_but_legacy_blank_values_remain_allowed(): void
    {
        $this->makeTenant('npsn-school-a', null);
        $this->makeTenant('npsn-school-b', null);
        $this->makeTenant('npsn-school-c', '12345678');

        $this->assertDatabaseCount('tenants', 3);
        $this->expectException(QueryException::class);

        $this->makeTenant('npsn-school-d', '12345678');
    }

    private function makeTenant(string $slug, ?string $npsn): Tenant
    {
        return Tenant::query()->create([
            'name' => $slug,
            'slug' => $slug,
            'institution_type' => 'paud',
            'npsn' => $npsn,
            'is_active' => true,
        ]);
    }
}
