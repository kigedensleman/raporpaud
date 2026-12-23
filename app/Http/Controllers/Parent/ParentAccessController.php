<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Academic\Student;
use App\Models\Core\SystemSetting;
use App\Models\Core\Tenant;
use App\Services\FonnteWhatsAppSender;
use App\Support\IndonesianPhoneNumber;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ParentAccessController extends Controller
{
    private const OTP_TTL_SECONDS = 300;

    private const OTP_PENDING_TTL_SECONDS = 600;

    private const PARENT_SESSION_TTL_SECONDS = 28800;

    public function login(Tenant $tenant): Response|RedirectResponse
    {
        $this->ensureTenantActive($tenant);

        if ($this->activeParentSession(request(), $tenant)) {
            return redirect()->route('parent.portfolio', ['tenant' => $tenant->slug]);
        }

        return $this->privateView('parent.login', compact('tenant'));
    }

    public function requestOtp(Request $request, Tenant $tenant, FonnteWhatsAppSender $sender): RedirectResponse
    {
        $this->ensureTenantActive($tenant);
        $request->validate(['phone' => ['required', 'string', 'max:32']]);

        $phone = IndonesianPhoneNumber::normalize($request->string('phone')->toString());
        $phoneHash = $phone ? $this->phoneHash($phone) : null;
        $request->session()->forget('parent_portal');
        $request->session()->put('parent_otp_pending', [
            'tenant_id' => $tenant->id,
            'phone' => $phone,
            'requested_at' => now()->timestamp,
        ]);

        $ipKey = 'parent-otp:request:ip:' . hash('sha256', (string) $request->ip());
        $ipBlocked = RateLimiter::tooManyAttempts($ipKey, 10);
        if (! $ipBlocked) {
            RateLimiter::hit($ipKey, 3600);
        }

        $phoneKey = $phoneHash ? 'parent-otp:request:phone:' . $phoneHash : null;
        $phoneBlocked = $phoneKey ? RateLimiter::tooManyAttempts($phoneKey, 3) : false;
        if ($phoneKey && ! $phoneBlocked) {
            RateLimiter::hit($phoneKey, 900);
        }

        $eligible = $phone && Student::query()
            ->where('tenant_id', $tenant->id)
            ->where('parent_phone_normalized', $phone)
            ->whereHas('paudReports', fn ($query) => $query->where('status', 'published'))
            ->exists();

        $providerReady = SystemSetting::getValue('whatsapp_otp_provider', 'none') === 'fonnte'
            && filled(SystemSetting::getValue('whatsapp_otp_fonnte_token', null, true));

        if ($eligible && $providerReady && ! $ipBlocked && ! $phoneBlocked) {
            $code = (string) random_int(100000, 999999);
            $message = "Kode masuk RaporPAUD Anda: {$code}. Berlaku 5 menit. Jangan bagikan kode ini kepada siapa pun. Jika Anda tidak meminta kode, abaikan pesan ini.";

            $sendResult = $sender->sendMessage($phone, $message);
            if ($sendResult['success']) {
                DB::table('parent_otp_challenges')->where('expires_at', '<', now())->delete();
                DB::table('parent_otp_challenges')
                    ->where('tenant_id', $tenant->id)
                    ->where('phone_hash', $phoneHash)
                    ->delete();

                DB::table('parent_otp_challenges')->insert([
                    'tenant_id' => $tenant->id,
                    'phone_hash' => $phoneHash,
                    'code_hash' => Hash::make($code),
                    'attempts' => 0,
                    'expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // The response stays identical for known, unknown, and throttled numbers.
        return redirect()
            ->route('parent.verify', ['tenant' => $tenant->slug])
            ->with('status', 'Jika nomor tersebut terdaftar dan memenuhi syarat, kode masuk akan dikirim melalui WhatsApp.');
    }

    public function verifyPage(Tenant $tenant): Response|RedirectResponse
    {
        $this->ensureTenantActive($tenant);
        $pending = session('parent_otp_pending');

        if (! is_array($pending)
            || (int) ($pending['tenant_id'] ?? 0) !== (int) $tenant->id
            || ! $pending['phone']
            || now()->timestamp - (int) ($pending['requested_at'] ?? 0) > self::OTP_PENDING_TTL_SECONDS) {
            session()->forget('parent_otp_pending');

            return redirect()->route('parent.login', ['tenant' => $tenant->slug])
                ->with('status', 'Silakan minta kode masuk kembali.');
        }

        return $this->privateView('parent.verify', compact('tenant'));
    }

    public function verifyOtp(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->ensureTenantActive($tenant);
        $request->validate(['code' => ['required', 'regex:/^[0-9]{6}$/']]);

        $pending = $request->session()->get('parent_otp_pending');
        if (! is_array($pending)
            || (int) ($pending['tenant_id'] ?? 0) !== (int) $tenant->id
            || ! ($pending['phone'] ?? null)
            || now()->timestamp - (int) ($pending['requested_at'] ?? 0) > self::OTP_PENDING_TTL_SECONDS) {
            $request->session()->forget('parent_otp_pending');

            return redirect()->route('parent.login', ['tenant' => $tenant->slug])
                ->with('status', 'Kode tidak cocok atau sudah kedaluwarsa. Minta kode baru.');
        }

        $phone = $pending['phone'];
        $phoneHash = $this->phoneHash($phone);
        $verifyIpKey = 'parent-otp:verify:ip:' . hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($verifyIpKey, 30)) {
            return back()->with('status', 'Terlalu banyak percobaan. Minta kode baru beberapa saat lagi.');
        }
        RateLimiter::hit($verifyIpKey, 900);

        $challenge = DB::table('parent_otp_challenges')
            ->where('tenant_id', $tenant->id)
            ->where('phone_hash', $phoneHash)
            ->first();

        if (! $challenge || Carbon::parse($challenge->expires_at)->isPast() || (int) $challenge->attempts >= 5) {
            DB::table('parent_otp_challenges')->where('tenant_id', $tenant->id)->where('phone_hash', $phoneHash)->delete();

            return back()->with('status', 'Kode tidak cocok atau sudah kedaluwarsa. Minta kode baru.');
        }

        if (! Hash::check($request->string('code')->toString(), $challenge->code_hash)) {
            $attempts = (int) $challenge->attempts + 1;
            if ($attempts >= 5) {
                DB::table('parent_otp_challenges')->where('id', $challenge->id)->delete();
            } else {
                DB::table('parent_otp_challenges')
                    ->where('id', $challenge->id)
                    ->update(['attempts' => $attempts, 'updated_at' => now()]);
            }

            return back()->with('status', 'Kode tidak cocok atau sudah kedaluwarsa. Minta kode baru.');
        }

        DB::table('parent_otp_challenges')->where('id', $challenge->id)->delete();
        $request->session()->forget('parent_otp_pending');
        $request->session()->regenerate();
        $request->session()->put('parent_portal', [
            'tenant_id' => $tenant->id,
            'phone' => $phone,
            'authenticated_at' => now()->timestamp,
        ]);

        return redirect()->route('parent.portfolio', ['tenant' => $tenant->slug]);
    }

    public function portfolio(Request $request, Tenant $tenant): Response|RedirectResponse
    {
        $this->ensureTenantActive($tenant);
        $access = $this->activeParentSession($request, $tenant);

        if (! $access) {
            return redirect()->route('parent.login', ['tenant' => $tenant->slug])
                ->with('status', 'Sesi orang tua berakhir. Silakan masuk kembali.');
        }

        $students = Student::query()
            ->where('tenant_id', $tenant->id)
            ->where('parent_phone_normalized', $access['phone'])
            ->whereHas('paudReports', fn ($query) => $query->where('status', 'published'))
            ->with(['paudReports' => fn ($query) => $query
                ->where('status', 'published')
                ->with('academicPeriod')])
            ->orderBy('full_name')
            ->get(['id', 'tenant_id', 'full_name', 'nickname']);

        $aspectFields = [
            ['key' => 'religion_moral', 'label' => 'Nilai Agama dan Budi Pekerti', 'field' => 'religion_moral_narrative', 'photos' => 'religion_moral_photos'],
            ['key' => 'identity', 'label' => 'Jati Diri', 'field' => 'identity_narrative', 'photos' => 'identity_photos'],
            ['key' => 'literacy_steam', 'label' => 'Literasi & STEAM', 'field' => 'literacy_steam_narrative', 'photos' => 'literacy_steam_photos'],
            ['key' => 'habits', 'label' => '7 Kebiasaan Anak Indonesia Hebat', 'field' => 'habits_narrative', 'photos' => 'habits_photos'],
            ['key' => 'p5', 'label' => 'Projek P5', 'field' => 'p5_narrative', 'photos' => 'p5_photos'],
        ];

        $portfolio = $students->map(function (Student $student) use ($aspectFields, $tenant): array {
            $reports = $student->paudReports
                ->sortByDesc(fn ($report) => $report->academicPeriod?->report_date?->getTimestamp() ?? (int) $report->academic_period_id)
                ->map(function ($report) use ($aspectFields, $tenant): array {
                    $sections = [];
                    foreach ($aspectFields as $aspect) {
                        $narrative = trim((string) ($report->{$aspect['field']} ?? ''));
                        $photoPaths = $report->{$aspect['photos']} ?? [];
                        if (is_string($photoPaths)) {
                            $photoPaths = json_decode($photoPaths, true) ?: [];
                        }

                        $photos = [];
                        foreach (is_array($photoPaths) ? $photoPaths : [] as $index => $path) {
                            if (! is_string($path)
                                || ! Str::startsWith($path, 'tenants/' . $tenant->id . '/rapor/')
                                || Str::contains($path, '..') || str_contains($path, chr(92))
                                || ! Storage::disk('local')->exists($path)) {
                                continue;
                            }

                            $photos[] = [
                                'url' => route('parent.photo', [
                                    'tenant' => $tenant->slug,
                                    'report' => $report->id,
                                    'aspect' => $aspect['key'],
                                    'index' => $index,
                                ]),
                                'alt' => 'Foto dokumentasi ' . $aspect['label'],
                            ];
                        }

                        if ($narrative !== '' || $photos !== []) {
                            $sections[] = [
                                'label' => $aspect['label'],
                                'narrative' => $narrative,
                                'photos' => $photos,
                            ];
                        }
                    }

                    $period = $report->academicPeriod;

                    return [
                        'period' => trim(($period?->academic_year ?? '') . ' · ' . ($period?->name ?? 'Periode tidak diketahui'), ' ·'),
                        'report_date' => $period?->report_date?->locale('id')->translatedFormat('d F Y'),
                        'sections' => $sections,
                    ];
                })->values()->all();

            return ['name' => $student->full_name, 'reports' => $reports];
        })->values()->all();

        return $this->privateView('parent.portfolio', compact('tenant', 'portfolio'));
    }

    public function logout(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->session()->forget(['parent_portal', 'parent_otp_pending']);

        return redirect()->route('parent.login', ['tenant' => $tenant->slug])
            ->with('status', 'Anda sudah keluar dari portal orang tua.');
    }

    private function activeParentSession(Request $request, Tenant $tenant): ?array
    {
        $access = $request->session()->get('parent_portal');
        if (! is_array($access)
            || (int) ($access['tenant_id'] ?? 0) !== (int) $tenant->id
            || now()->timestamp - (int) ($access['authenticated_at'] ?? 0) > self::PARENT_SESSION_TTL_SECONDS) {
            $request->session()->forget('parent_portal');

            return null;
        }

        return $access;
    }

    private function privateView(string $view, array $data): Response
    {
        return response()->view($view, $data)
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function phoneHash(string $phone): string
    {
        return hash_hmac('sha256', $phone, (string) config('app.key'));
    }

    private function ensureTenantActive(Tenant $tenant): void
    {
        abort_unless(app(\App\Services\TenantProductAccess::class)->canView($tenant), 404);
    }
}
