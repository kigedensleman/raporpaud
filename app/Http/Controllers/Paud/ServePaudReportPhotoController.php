<?php

namespace App\Http\Controllers\Paud;

use App\Http\Controllers\Controller;
use App\Models\Core\Tenant;
use App\Models\Paud\PaudReport;
use App\Services\TenantMembershipAuthorizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServePaudReportPhotoController extends Controller
{
    public function staff(Request $request, PaudReport $report, string $aspect, int $index): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user, 403);
        $authorizer = app(TenantMembershipAuthorizer::class);

        $report->loadMissing(['tenant', 'student.classGroup']);
        $tenant = $report->tenant;
        $isSuperAdmin = $user->role === 'super_admin';
        abort_unless($tenant && app(\App\Services\TenantProductAccess::class)->canView($tenant), 404);
        abort_unless($isSuperAdmin || $authorizer->allows($user, $tenant), 404);

        if (! $isSuperAdmin && $tenant && $authorizer->roleFor($user, $tenant) === 'teacher') {
            abort_unless((int) $report->student?->classGroup?->homeroom_teacher_id === (int) $user->id, 404);
        }

        abort_unless($report->status === 'published', 404);

        return $this->servePrivatePhoto($report, $aspect, $index);
    }

    public function parent(Request $request, Tenant $tenant, PaudReport $report, string $aspect, int $index): BinaryFileResponse
    {
        abort_unless(app(\App\Services\TenantProductAccess::class)->canView($tenant), 404);

        $access = $request->session()->get('parent_portal');
        abort_unless(
            is_array($access)
                && (int) ($access['tenant_id'] ?? 0) === (int) $tenant->id
                && now()->timestamp - (int) ($access['authenticated_at'] ?? 0) <= 28800,
            404,
        );

        $report->loadMissing('student');
        abort_unless(
            (int) $report->tenant_id === (int) $tenant->id
                && $report->status === 'published'
                && hash_equals((string) ($access['phone'] ?? ''), (string) $report->student?->parent_phone_normalized),
            404,
        );

        return $this->servePrivatePhoto($report, $aspect, $index);
    }

    private function servePrivatePhoto(PaudReport $report, string $aspect, int $index): BinaryFileResponse
    {
        $fields = [
            'religion_moral' => 'religion_moral_photos',
            'identity' => 'identity_photos',
            'literacy_steam' => 'literacy_steam_photos',
            'habits' => 'habits_photos',
            'p5' => 'p5_photos',
        ];
        abort_unless(isset($fields[$aspect]) && $index >= 0 && $index < 3, 404);

        $paths = $report->{$fields[$aspect]} ?? [];
        if (is_string($paths)) {
            $paths = json_decode($paths, true) ?: [];
        }
        $path = is_array($paths) ? ($paths[$index] ?? null) : null;

        $tenantPrefix = 'tenants/' . $report->tenant_id . '/rapor/';
        abort_unless(
            is_string($path)
                && Str::startsWith($path, $tenantPrefix)
                && ! Str::contains($path, '..')
                && ! str_contains($path, chr(92))
                && ! preg_match('#^https?://#i', $path)
                && Storage::disk('local')->exists($path),
            404,
        );

        $mimeType = Storage::disk('local')->mimeType($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
