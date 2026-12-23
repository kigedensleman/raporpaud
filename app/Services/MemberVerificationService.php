<?php

namespace App\Services;

use App\Contracts\MemberVerificationDelivery;
use App\Models\Core\MemberVerificationChallenge;
use App\Models\User;
use App\Support\IndonesianPhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class MemberVerificationService
{
    public const PURPOSE_ONBOARDING = 'member_onboarding';

    private const OTP_TTL_SECONDS = 300;

    private const OTP_MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const MAX_SENDS_PER_HOUR = 5;

    public function __construct(private readonly MemberVerificationDelivery $delivery) {}

    public function requestCode(User $user, string $channel): bool
    {
        $channel = Str::lower(trim($channel));
        if (! $this->eligibleMember($user) || $user->member_verified_at || ! in_array($channel, ['email', 'whatsapp'], true)) {
            return false;
        }

        $destination = $this->destination($user, $channel);
        $destinationHash = $this->destinationHash($destination);
        if ($destination === null || $destinationHash === null) {
            return false;
        }

        $cooldownKey = 'member-otp:cooldown:' . $channel . ':' . $destinationHash;
        $hourlyKey = 'member-otp:hourly:' . $channel . ':' . $destinationHash;
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)
            || RateLimiter::tooManyAttempts($hourlyKey, self::MAX_SENDS_PER_HOUR)) {
            return false;
        }

        RateLimiter::hit($cooldownKey, self::RESEND_COOLDOWN_SECONDS);
        RateLimiter::hit($hourlyKey, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();
        $challenge = MemberVerificationChallenge::query()->create([
            'user_id' => $user->getKey(),
            'channel' => $channel,
            'purpose' => self::PURPOSE_ONBOARDING,
            'destination_hash' => $destinationHash,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => $now->copy()->addSeconds(self::OTP_TTL_SECONDS),
            'last_sent_at' => $now,
        ]);

        try {
            $sent = $this->delivery->send($user, $channel, $code, (int) (self::OTP_TTL_SECONDS / 60));
        } catch (Throwable) {
            $sent = false;
        }

        if (! $sent) {
            $challenge->delete();

            return false;
        }

        return DB::transaction(function () use ($user, $channel, $challenge, $destination): bool {
            $lockedUser = User::query()->lockForUpdate()->find($user->getKey());
            if (! $lockedUser || ! $this->eligibleMember($lockedUser) || $lockedUser->member_verified_at) {
                $challenge->delete();

                return false;
            }

            MemberVerificationChallenge::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('purpose', self::PURPOSE_ONBOARDING)
                ->whereNull('consumed_at')
                ->where('id', '<>', $challenge->getKey())
                ->update(['consumed_at' => now(), 'updated_at' => now()]);

            $attributes = ['member_verification_channel' => $channel];
            if ($channel === 'whatsapp') {
                $attributes['whatsapp_phone'] = $destination;
            }
            $lockedUser->forceFill($attributes)->save();

            return true;
        });
    }

    public function verifyCode(User $user, string $channel, string $code): bool
    {
        $channel = Str::lower(trim($channel));
        if (! $this->eligibleMember($user)
            || ! in_array($channel, ['email', 'whatsapp'], true)
            || ! preg_match('/^[0-9]{6}$/', $code)) {
            return false;
        }

        return DB::transaction(function () use ($user, $channel, $code): bool {
            $lockedUser = User::query()->lockForUpdate()->find($user->getKey());
            if (! $lockedUser || ! $this->eligibleMember($lockedUser)
                || $lockedUser->member_verified_at
                || $lockedUser->member_verification_channel !== $channel) {
                return false;
            }

            $challenge = MemberVerificationChallenge::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('channel', $channel)
                ->where('purpose', self::PURPOSE_ONBOARDING)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $challenge) {
                return false;
            }

            if ($challenge->expires_at->isPast() || $challenge->attempts >= self::OTP_MAX_ATTEMPTS) {
                $challenge->forceFill(['consumed_at' => now()])->save();

                return false;
            }

            $destination = $this->destination($lockedUser, $channel);
            $destinationHash = $this->destinationHash($destination);
            if ($destinationHash === null || ! hash_equals($challenge->destination_hash, $destinationHash)) {
                $challenge->forceFill(['consumed_at' => now()])->save();

                return false;
            }

            if (! Hash::check($code, $challenge->code_hash)) {
                $attempts = $challenge->attempts + 1;
                $challenge->forceFill([
                    'attempts' => $attempts,
                    'consumed_at' => $attempts >= self::OTP_MAX_ATTEMPTS ? now() : null,
                ])->save();

                return false;
            }

            $challenge->forceFill(['consumed_at' => now()])->save();
            MemberVerificationChallenge::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('purpose', self::PURPOSE_ONBOARDING)
                ->whereNull('consumed_at')
                ->where('id', '<>', $challenge->getKey())
                ->update(['consumed_at' => now(), 'updated_at' => now()]);

            $verifiedAt = now();
            $attributes = [
                'member_verification_channel' => $channel,
                'member_verified_at' => $verifiedAt,
            ];
            $attributes[$channel === 'email' ? 'email_verified_at' : 'whatsapp_verified_at'] = $verifiedAt;
            $lockedUser->forceFill($attributes)->save();

            return true;
        });
    }

    private function eligibleMember(User $user): bool
    {
        return $user->exists && $user->is_active && $user->role === 'tenant_admin';
    }

    private function destination(User $user, string $channel): ?string
    {
        if ($channel === 'email') {
            $email = Str::lower(trim((string) $user->email));

            return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
        }

        if ($channel === 'whatsapp') {
            return IndonesianPhoneNumber::normalize($user->whatsapp_phone);
        }

        return null;
    }

    private function destinationHash(?string $destination): ?string
    {
        $key = config('app.key');
        if ($destination === null || ! is_string($key) || trim($key) === '') {
            return null;
        }

        return hash_hmac('sha256', $destination, $key);
    }
}
