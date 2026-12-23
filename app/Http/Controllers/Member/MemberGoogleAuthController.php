<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Core\MemberVerificationChallenge;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MemberGoogleAuthController extends Controller
{
    private const FLOW_SESSION_KEY = 'member_google_oauth';

    private const FLOW_TTL_SECONDS = 600;

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('member.register')->withErrors([
                'google' => 'Pendaftaran dengan Google belum diaktifkan. Gunakan email dan kata sandi untuk sementara.',
            ]);
        }

        $state = Str::random(64);
        $verifier = Str::random(96);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $request->session()->put(self::FLOW_SESSION_KEY, [
            'state' => $state,
            'verifier' => $verifier,
            'started_at' => now()->timestamp,
        ]);

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
            'access_type' => 'online',
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $flow = $request->session()->pull(self::FLOW_SESSION_KEY);
        $returnedState = $request->query('state');
        $code = $request->query('code');

        if ($request->filled('error')) {
            return redirect()->route('member.register')->withErrors([
                'google' => 'Proses masuk Google dibatalkan atau tidak berhasil. Anda dapat mencoba lagi.',
            ]);
        }

        if (! $this->isConfigured()
            || ! is_array($flow)
            || ! is_string($flow['state'] ?? null)
            || ! is_string($flow['verifier'] ?? null)
            || ! is_numeric($flow['started_at'] ?? null)
            || now()->timestamp - (int) $flow['started_at'] > self::FLOW_TTL_SECONDS
            || ! is_string($returnedState)
            || ! hash_equals($flow['state'], $returnedState)
            || ! is_string($code)
            || trim($code) === '') {
            return redirect()->route('member.login')->withErrors([
                'google' => 'Sesi verifikasi Google tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.',
            ]);
        }

        try {
            $tokenResponse = Http::asForm()
                ->acceptJson()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'code' => $code,
                    'code_verifier' => $flow['verifier'],
                    'grant_type' => 'authorization_code',
                    'redirect_uri' => config('services.google.redirect'),
                ]);

            if (! $tokenResponse->successful() || ! is_string($tokenResponse->json('access_token'))) {
                return redirect()->route('member.login')->withErrors([
                    'google' => 'Google tidak dapat memverifikasi proses masuk. Silakan coba lagi.',
                ]);
            }

            $profileResponse = Http::withToken($tokenResponse->json('access_token'))
                ->acceptJson()
                ->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (Throwable) {
            return redirect()->route('member.login')->withErrors([
                'google' => 'Layanan verifikasi Google sedang tidak dapat dijangkau. Coba lagi nanti.',
            ]);
        }

        if (! $profileResponse->successful()) {
            return redirect()->route('member.login')->withErrors([
                'google' => 'Profil Google tidak dapat diverifikasi. Silakan coba lagi.',
            ]);
        }

        $profile = $profileResponse->json();
        $googleId = is_array($profile) ? ($profile['sub'] ?? null) : null;
        $email = is_array($profile) ? Str::lower(trim((string) ($profile['email'] ?? ''))) : '';
        $emailVerified = is_array($profile) && filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $name = is_array($profile) ? trim((string) ($profile['name'] ?? '')) : '';

        if (! is_string($googleId) || $googleId === '' || strlen($googleId) > 255
            || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $emailVerified) {
            return redirect()->route('member.login')->withErrors([
                'google' => 'Google tidak mengembalikan email terverifikasi yang dapat digunakan. Pilih akun Google lain atau gunakan pendaftaran biasa.',
            ]);
        }

        try {
            $member = DB::transaction(function () use ($googleId, $email, $name): User {
                $member = User::query()->where('google_id', $googleId)->lockForUpdate()->first();

                if ($member) {
                    $this->assertMemberAccount($member);
                    if (Str::lower(trim($member->email)) !== $email) {
                        throw ValidationException::withMessages([
                            'google' => 'Email akun Member tidak cocok dengan akun Google yang tertaut. Hubungi admin untuk bantuan.',
                        ]);
                    }

                    return $this->markGoogleVerified($member, $googleId);
                }

                $member = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($member) {
                    $this->assertMemberAccount($member);
                    if (filled($member->google_id) && ! hash_equals((string) $member->google_id, $googleId)) {
                        throw ValidationException::withMessages([
                            'google' => 'Email ini sudah tertaut ke akun Google lain. Hubungi admin untuk bantuan.',
                        ]);
                    }

                    return $this->markGoogleVerified($member, $googleId);
                }

                $now = now();
                return User::query()->create([
                    'name' => $name !== '' ? $name : Str::before($email, '@'),
                    'email' => $email,
                    // Google is the credential for this account; never expose or email this random value.
                    'password' => Str::random(96),
                    'google_id' => $googleId,
                    'role' => 'tenant_admin',
                    'is_active' => true,
                    'email_verified_at' => $now,
                    'member_verification_channel' => 'email',
                    'member_verified_at' => $now,
                ]);
            });
        } catch (ValidationException $exception) {
            return redirect()->route('member.login')->withErrors($exception->errors());
        } catch (Throwable) {
            return redirect()->route('member.login')->withErrors([
                'google' => 'Akun Google belum dapat dihubungkan. Periksa apakah email sudah terdaftar, lalu coba masuk lagi.',
            ]);
        }

        Auth::login($member);
        $request->session()->regenerate();

        return redirect()->intended(route('member.schools.create'))->with(
            'status',
            'Berhasil masuk dengan Google. Email Google yang sudah terverifikasi digunakan untuk verifikasi kontak Member.',
        );
    }

    public static function configured(): bool
    {
        $redirect = (string) config('services.google.redirect', '');

        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filter_var($redirect, FILTER_VALIDATE_URL) !== false
            && parse_url($redirect, PHP_URL_SCHEME) === 'https';
    }

    private function isConfigured(): bool
    {
        return self::configured();
    }

    private function assertMemberAccount(User $member): void
    {
        if (! $member->is_active || $member->role !== 'tenant_admin') {
            throw ValidationException::withMessages([
                'google' => 'Akun Google ini tidak dapat masuk ke Area Member.',
            ]);
        }
    }

    private function markGoogleVerified(User $member, string $googleId): User
    {
        $now = now();
        $member->memberVerificationChallenges()
            ->where('purpose', 'member_onboarding')
            ->whereNull('consumed_at')
            ->update(['consumed_at' => $now, 'updated_at' => $now]);

        $member->forceFill([
            'google_id' => $googleId,
            'email_verified_at' => $member->email_verified_at ?? $now,
            'member_verification_channel' => 'email',
            'member_verified_at' => $member->member_verified_at ?? $now,
        ])->save();

        return $member;
    }
}
