<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Paud\PrintPaudReportController;
use App\Http\Controllers\Academic\DapodikCsvImportController;
use App\Http\Controllers\Academic\DapodikHelperDownloadController;
use App\Http\Controllers\Academic\DapodikHelperUploadController;
use App\Http\Controllers\Paud\ServePaudReportPhotoController;
use App\Http\Controllers\Parent\ParentAccessController;
use App\Http\Controllers\Admin\ServiceActivationRequestController;
use App\Http\Controllers\Member\MemberAuthController;
use App\Http\Controllers\Member\MemberGoogleAuthController;
use App\Http\Controllers\Member\MemberSchoolController;
use App\Http\Controllers\Member\MemberServiceRequestController;
use App\Http\Middleware\EnsureAuthenticatedMember;
use App\Http\Middleware\EnsureAuthenticatedSuperAdmin;
use App\Models\User;
use App\Models\Core\SystemSetting;
use App\Models\Core\Tenant;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Academic\DapodikHelperInstallerDownloadController;


Route::get('/', function () {
    $color = static function (string $key, string $default): string {
        $value = SystemSetting::getValue($key, $default);

        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? $value : $default;
    };

    $logoPath = SystemSetting::getValue('landing_logo_path');
    $whatsapp = preg_replace('/\D+/', '', (string) SystemSetting::getValue('landing_whatsapp_number', '6289649159955'));

    return view('welcome', [
        'landing' => [
            'brand_name' => SystemSetting::getValue('landing_brand_name', 'RaporPAUD'),
            'brand_badge' => SystemSetting::getValue('landing_brand_badge', 'Kurikulum Merdeka'),
            'logo_text' => SystemSetting::getValue('landing_logo_text', 'R'),
            'logo_url' => filled($logoPath) ? Storage::disk('public')->url($logoPath) : null,
            'hero_pill' => SystemSetting::getValue('landing_hero_pill', 'Untuk KB, TK, RA & SPS se-Indonesia'),
            'hero_title' => SystemSetting::getValue('landing_hero_title', 'Susun Narasi Rapor PAUD Lebih Cepat, Hangat, dan Siap Cetak'),
            'hero_description' => SystemSetting::getValue('landing_hero_description', 'Tak perlu lagi lembur mengetik narasi rapor satu per satu. Cukup centang indikator capaian pembelajaran anak, biarkan asisten cerdas merangkai paragraf alami, unggah foto kegiatan, lalu unduh buku rapor PDF dalam hitungan detik.'),
            'primary_color' => $color('landing_primary_color', '#059669'),
            'primary_hover_color' => $color('landing_primary_hover_color', '#047857'),
            'whatsapp_number' => $whatsapp ?: '6289649159955',
        ],
    ]);
})->name('home');

Route::prefix('member')->name('member.')->group(function (): void {
    Route::get('/register', [MemberAuthController::class, 'register'])->name('register');
    Route::post('/register', [MemberAuthController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/login', [MemberAuthController::class, 'login'])->name('login');
    Route::post('/login', [MemberAuthController::class, 'authenticate'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/google/redirect', [MemberGoogleAuthController::class, 'redirect'])
        ->middleware('throttle:10,1')
        ->name('google.redirect');
    Route::get('/google/callback', [MemberGoogleAuthController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('google.callback');
    Route::post('/logout', [MemberAuthController::class, 'logout'])->middleware(EnsureAuthenticatedMember::class)->name('logout');

    Route::middleware(EnsureAuthenticatedMember::class)->group(function (): void {
        Route::get('/', fn () => redirect()->route('member.schools.create'))->name('home');
        Route::get('/schools/create', [MemberSchoolController::class, 'create'])->name('schools.create');
        Route::get('/services', [MemberServiceRequestController::class, 'index'])->name('services.index');
        Route::post('/service-requests', [MemberServiceRequestController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('service-requests.store');
        Route::post('/verification/request', [MemberSchoolController::class, 'requestVerification'])
            ->middleware('throttle:10,1')
            ->name('verification.request');
        Route::post('/verification/confirm', [MemberSchoolController::class, 'confirmVerification'])
            ->middleware('throttle:10,15')
            ->name('verification.confirm');
        Route::post('/schools', [MemberSchoolController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('schools.store');
    });
});

Route::get('/operator/service-requests', [ServiceActivationRequestController::class, 'index'])
    ->middleware(EnsureAuthenticatedSuperAdmin::class)
    ->name('operator.service-requests.index');

Route::prefix('orang-tua/{tenant:slug}')->name('parent.')->group(function (): void {
    Route::get('/', [ParentAccessController::class, 'login'])->name('login');
    Route::post('/request-otp', [ParentAccessController::class, 'requestOtp'])->middleware('throttle:10,1')->name('request-otp');
    Route::get('/verifikasi', [ParentAccessController::class, 'verifyPage'])->name('verify');
    Route::post('/verifikasi', [ParentAccessController::class, 'verifyOtp'])->middleware('throttle:30,15')->name('verify-otp');
    Route::get('/portofolio', [ParentAccessController::class, 'portfolio'])->name('portfolio');
    Route::get('/foto/{report}/{aspect}/{index}', [ServePaudReportPhotoController::class, 'parent'])
        ->whereNumber('report')
        ->whereNumber('index')
        ->name('photo');
    Route::post('/keluar', [ParentAccessController::class, 'logout'])->name('logout');
});

Route::post('/dapodik-helper/import-sessions/{sessionId}/upload', DapodikHelperUploadController::class)
    ->whereUuid('sessionId')
    ->middleware('throttle:5,1')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->name('dapodik-helper.upload');

Route::middleware(['auth'])->group(function () {
    Route::get('/app/{tenant:slug}/dapodik-helper/download', DapodikHelperDownloadController::class)
        ->name('app.dapodik-helper.download');

    Route::match(['get', 'post'], '/app/{tenant:slug}/dapodik-import', DapodikCsvImportController::class)
        ->middleware('throttle:20,1')
        ->name('app.dapodik-import');

    Route::get('/paud/report/{report}/print', PrintPaudReportController::class)
        ->name('paud.report.print');
    Route::get('/paud/report/{report}/photo/{aspect}/{index}', [ServePaudReportPhotoController::class, 'staff'])
        ->whereNumber('report')
        ->whereNumber('index')
        ->name('paud.report.photo');

        Route::get('/app/{tenant:slug}/dapodik-helper/installer', DapodikHelperInstallerDownloadController::class)
    ->name('app.dapodik-helper.installer-download');
});

// Rute Demo 1-Klik (Kepala PAUD & Guru)
Route::get('/demo/{role}', function (string $role) {
    $email = $role === 'guru' ? 'demo.guru@raporpaud.id' : 'demo.operator@raporpaud.id';
    $user = User::where('email', $email)->where('is_active', true)->with('tenant')->first();

    if (! $user) {
        return redirect()->route('home')->with('error', 'Akun demo belum disiapkan.');
    }

    if (! $user->tenant || $user->tenant->slug !== Tenant::DEMO_TENANT_SLUG) {
        return redirect()->route('home')->with('error', 'Akun demo belum terhubung ke lembaga demo.');
    }

    Auth::login($user);
    request()->session()->regenerate();

    return redirect('/app/' . $user->tenant->slug);
})->whereIn('role', ['kepala', 'guru'])->name('demo.login');



Route::post('/keluar', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('landing.logout');
