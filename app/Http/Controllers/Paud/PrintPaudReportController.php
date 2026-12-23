<?php

namespace App\Http\Controllers\Paud;

use App\Http\Controllers\Controller;
use App\Models\Paud\PaudLearningObjective;
use App\Models\Paud\PaudReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class PrintPaudReportController extends Controller
{
    public function __invoke(PaudReport $report)
    {
        $user = Auth::user();
        $report->loadMissing('tenant');
        $tenant = $report->tenant;
        $isSuperAdmin = $user?->role === 'super_admin';

        abort_unless(
            $user && ($isSuperAdmin || ($tenant && app(\App\Services\TenantMembershipAuthorizer::class)->allows($user, $tenant))),
            403,
            'Anda tidak memiliki akses ke dokumen rapor ini.',
        );

        // Until product entitlements replace the legacy tenant-wide field, keep
        // expired RaporPAUD tenants from printing through this standalone route.
        if (! $isSuperAdmin) {
            abort_unless($tenant->hasActiveSubscription(), 403, 'Masa aktif layanan lembaga Anda telah berakhir.');
        }

        $report->load(['tenant', 'academicPeriod', 'student.classGroup.homeroomTeacher', 'reviewedBy']);
        $tenant = $report->tenant;
        $student = $report->student;

        // Daftar ATP global + kustom lembaga untuk tabel ceklis BM/SM.
        // Diurutkan berdasarkan id agar urutan subelemen & tujuan pembelajaran
        // mengikuti panduan (subelemen 1, 2, 3, ... lalu tujuan 1, 2, 3, ...).
        $objectives = PaudLearningObjective::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereIn('aspect', ['religion_moral', 'identity', 'literacy_steam'])
            ->where(function ($q) use ($tenant) {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id);
            })
            ->orderBy('id')
            ->get()
            ->groupBy('aspect');

        $pdf = Pdf::loadView('pdf.paud.report-card', [
            'report' => $report,
            'tenant' => $tenant,
            'student' => $student,
            'period' => $report->academicPeriod,
            'objectivesByAspect' => $objectives,
            'logoBase64' => $this->imageToBase64($tenant->logo_path, 400),
            'studentPhotoBase64' => $this->imageToBase64($student->photo_path, 300),
            'religionPhotos' => $this->convertArrayPhotos($report->religion_moral_photos),
            'identityPhotos' => $this->convertArrayPhotos($report->identity_photos),
            'literacyPhotos' => $this->convertArrayPhotos($report->literacy_steam_photos),
            'habitsPhotos' => $this->convertArrayPhotos($report->habits_photos),
            'p5Photos' => $this->convertArrayPhotos($report->p5_photos),
        ])
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'defaultFont' => 'Helvetica',
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'dpi' => 96,
        ]);

        $filename = 'Rapor_' . str_replace(' ', '_', $student->full_name) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Mengubah array path foto (atau JSON string) menjadi array data URI.
     */
    private function convertArrayPhotos($paths): array
    {
        if (is_string($paths)) {
            $paths = json_decode($paths, true) ?: [];
        }

        if (empty($paths) || ! is_array($paths)) {
            return [];
        }

        $result = [];
        foreach ($paths as $path) {
            $base64 = $this->imageToBase64($path, 500);
            if ($base64) {
                $result[] = $base64;
            }
        }

        return $result;
    }

    /**
     * Mengubah path gambar (lokal maupun URL) menjadi data URI JPEG,
     * dengan pelebaran maksimal agar ukuran file PDF tetap ringan.
     */
    private function imageToBase64(?string $relativePath, int $maxWidth = 500): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $contents = null;
        $fullPath = null;

        if (preg_match('#^https?://#i', $relativePath)) {
            // Gambar dari remote storage (S3, dll) tetap di-embed sebagai base64
            // sehingga PDF bisa dirender dengan isRemoteEnabled = false.
            $contents = @file_get_contents($relativePath);
        } else {
            $relativePath = ltrim($relativePath, '/');
            $possiblePaths = [
                storage_path('app/private/' . $relativePath),
                storage_path('app/public/' . $relativePath),
                public_path($relativePath),
            ];

            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $fullPath = $path;
                    break;
                }
            }

            if (! $fullPath) {
                return null;
            }

            $contents = @file_get_contents($fullPath);
        }

        if (! $contents) {
            return null;
        }

        $info = @getimagesize($fullPath ?: 'data://image/jpeg;base64,' . base64_encode($contents));
        if (! $info) {
            return null;
        }

        [$origWidth, $origHeight, $type] = $info;
        $sourceImage = match ($type) {
            IMAGETYPE_JPEG => $fullPath ? @imagecreatefromjpeg($fullPath) : @imagecreatefromstring($contents),
            IMAGETYPE_PNG => $fullPath ? @imagecreatefrompng($fullPath) : @imagecreatefromstring($contents),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp')
                ? ($fullPath ? @imagecreatefromwebp($fullPath) : @imagecreatefromstring($contents))
                : null,
            default => @imagecreatefromstring($contents),
        };

        if (! $sourceImage) {
            return 'data:' . $info['mime'] . ';base64,' . base64_encode($contents);
        }

        if ($origWidth > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int) round(($origHeight / $origWidth) * $maxWidth);
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            imagecopyresampled($resized, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
            imagedestroy($sourceImage);
            $sourceImage = $resized;
        }

        ob_start();
        imagejpeg($sourceImage, null, 75);
        $jpegData = ob_get_clean();
        imagedestroy($sourceImage);

        return 'data:image/jpeg;base64,' . base64_encode($jpegData);
    }
}
