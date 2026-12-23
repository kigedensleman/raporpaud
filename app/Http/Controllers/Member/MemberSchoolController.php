<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Core\MemberVerificationChallenge;
use App\Models\Core\TenantMembership;
use App\Models\User;
use App\Services\MemberSchoolOnboardingService;
use App\Services\MemberVerificationService;
use App\Support\IndonesianPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberSchoolController extends Controller
{
    public function create(Request $request): View
    {
        $member = $this->member($request);
        $pendingChallenge = null;

        if (! $member->member_verified_at && in_array($member->member_verification_channel, ['email', 'whatsapp'], true)) {
            $pendingChallenge = MemberVerificationChallenge::query()
                ->where('user_id', $member->getKey())
                ->where('channel', $member->member_verification_channel)
                ->where('purpose', MemberVerificationService::PURPOSE_ONBOARDING)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();
        }

        $schools = TenantMembership::query()
            ->with('tenant')
            ->where('user_id', $member->getKey())
            ->latest('id')
            ->get()
            ->pluck('tenant')
            ->filter();

        return view('member.schools.create', compact('member', 'pendingChallenge', 'schools'));
    }

    public function requestVerification(Request $request, MemberVerificationService $verification): RedirectResponse
    {
        $member = $this->member($request);
        if ($member->member_verified_at) {
            return redirect()->route('member.schools.create')->with('status', 'Kontak Member sudah terverifikasi. Anda dapat mendaftarkan sekolah.');
        }

        $validated = Validator::make($request->all(), [
            'channel' => ['required', Rule::in(['email', 'whatsapp'])],
            'whatsapp_phone' => ['nullable', 'string', 'max:32', 'required_if:channel,whatsapp'],
        ])->validate();

        if ($validated['channel'] === 'whatsapp') {
            $phone = IndonesianPhoneNumber::normalize($validated['whatsapp_phone'] ?? null);
            if ($phone === null) {
                return back()->withErrors(['whatsapp_phone' => 'Masukkan nomor WhatsApp Indonesia yang valid.'])->withInput();
            }

            $currentPhone = IndonesianPhoneNumber::normalize($member->whatsapp_phone);
            if ($phone !== $currentPhone) {
                DB::transaction(function () use ($member, $phone): void {
                    $member->forceFill([
                        'whatsapp_phone' => $phone,
                        'whatsapp_verified_at' => null,
                    ])->save();

                    if ($member->member_verification_channel === 'whatsapp') {
                        $member->memberVerificationChallenges()
                            ->where('channel', 'whatsapp')
                            ->where('purpose', MemberVerificationService::PURPOSE_ONBOARDING)
                            ->whereNull('consumed_at')
                            ->update(['consumed_at' => now(), 'updated_at' => now()]);
                        $member->forceFill(['member_verification_channel' => null])->save();
                    }
                });
                $member->refresh();
            }
        }

        if (! $verification->requestCode($member->fresh(), $validated['channel'])) {
            return back()->withErrors([
                'verification' => 'Kode belum dapat dikirim. Periksa kanal kontak atau ketersediaan provider, lalu coba lagi nanti.',
            ])->withInput();
        }

        return redirect()->route('member.schools.create')
            ->with('status', 'Kode verifikasi dikirim melalui kanal yang dipilih. Kode berlaku 5 menit.');
    }

    public function confirmVerification(Request $request, MemberVerificationService $verification): RedirectResponse
    {
        $member = $this->member($request);
        if ($member->member_verified_at) {
            return redirect()->route('member.schools.create')->with('status', 'Kontak Member sudah terverifikasi.');
        }

        $validated = $request->validate([
            'code' => ['required', 'regex:/^[0-9]{6}$/'],
        ]);
        $channel = $member->member_verification_channel;

        if (! in_array($channel, ['email', 'whatsapp'], true)
            || ! $verification->verifyCode($member, $channel, $validated['code'])) {
            return back()->withErrors([
                'verification' => 'Kode tidak cocok, sudah kedaluwarsa, atau percobaan habis. Minta kode baru.',
            ])->withInput();
        }

        return redirect()->route('member.schools.create')
            ->with('status', 'Kontak Member berhasil diverifikasi. Sekarang Anda dapat mendaftarkan sekolah.');
    }

    public function store(Request $request, MemberSchoolOnboardingService $onboarding): RedirectResponse
    {
        $member = $this->member($request);
        if (! $member->member_verified_at) {
            return redirect()->route('member.schools.create')
                ->withErrors(['member' => 'Verifikasi kontak Member terlebih dahulu.']);
        }

        $onboarding->createSchool($member, $request->only(['name', 'slug', 'npsn', 'institution_type']));

        return redirect()->route('member.schools.create')->with(
            'status',
            'Sekolah berhasil didaftarkan. Statusnya nonaktif sampai tahap aktivasi terpisah; belum ada trial atau langganan.',
        );
    }

    private function member(Request $request): User
    {
        $member = $request->user();
        abort_unless($member instanceof User && $member->is_active && $member->role === 'tenant_admin', 403);

        return $member->fresh() ?? $member;
    }
}
