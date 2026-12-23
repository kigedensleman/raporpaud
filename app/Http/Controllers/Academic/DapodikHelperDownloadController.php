<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Core\Tenant;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class DapodikHelperDownloadController extends Controller
{
    private const TRUSTED_ORIGIN_PLACEHOLDER = '__RAPORPAUD_TRUSTED_APP_ORIGIN_B64__';

    public function __invoke(Request $request, Tenant $tenant): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && app(\App\Services\TenantMembershipAuthorizer::class)->allows($user, $tenant, ['tenant_admin']), 404);
        app(\App\Services\TenantProductAccess::class)->abortUnlessCanDownload($tenant);
        abort_unless(class_exists(ZipArchive::class), 503, 'Fitur unduh helper memerlukan PHP ZipArchive.');

        $configuredUrl = (string) config('app.url');
        $parts = parse_url($configuredUrl);
        abort_unless(is_array($parts) && isset($parts['scheme'], $parts['host']), 503, 'APP_URL tidak valid untuk paket helper.');

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $isLoopback = in_array(trim($host, '[]'), ['localhost', '127.0.0.1', '::1'], true);
        abort_unless($scheme === 'https' || ($scheme === 'http' && $isLoopback), 503, 'Paket helper hanya dapat dibuat untuk HTTPS, kecuali localhost.');
        abort_unless(! isset($parts['user']) && ! isset($parts['pass']), 503, 'APP_URL tidak boleh berisi kredensial.');

        $trustedOrigin = $scheme . '://' . $host;
        $port = $parts['port'] ?? null;
        if ($port !== null && ! (($scheme === 'https' && (int) $port === 443) || ($scheme === 'http' && (int) $port === 80))) {
            $trustedOrigin .= ':' . $port;
        }

        $sourceDirectory = base_path('tools/dapodik/helper');
        $helperPath = $sourceDirectory . '/RaporPAUD-DapodikHelper.ps1';
        $installPath = $sourceDirectory . '/Install-Helper.ps1';
        $uninstallPath = $sourceDirectory . '/Uninstall-Helper.ps1';
        $readmePath = $sourceDirectory . '/README-INSTALL.md';

        foreach ([$helperPath, $installPath, $uninstallPath, $readmePath] as $sourcePath) {
            abort_unless(is_file($sourcePath) && is_readable($sourcePath), 503, 'Sumber paket helper belum lengkap.');
        }

        $helper = file_get_contents($helperPath);
        abort_unless(is_string($helper) && substr_count($helper, self::TRUSTED_ORIGIN_PLACEHOLDER) === 1, 503, 'Template helper tidak memiliki pin origin yang valid.');
        $helper = str_replace(self::TRUSTED_ORIGIN_PLACEHOLDER, base64_encode($trustedOrigin), $helper);

        $archivePath = tempnam(sys_get_temp_dir(), 'raporpaud-dapodik-helper-');
        if ($archivePath === false) {
            throw new RuntimeException('Paket helper sementara tidak dapat dibuat.');
        }

        $archive = new ZipArchive();
        try {
            if ($archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Arsip ZIP helper tidak dapat dibuat.');
            }

            $entries = [
                'RaporPAUD-DapodikHelper.ps1' => $helper,
                'Install-Helper.ps1' => file_get_contents($installPath),
                'Uninstall-Helper.ps1' => file_get_contents($uninstallPath),
                'README-INSTALL.md' => file_get_contents($readmePath),
            ];

            foreach ($entries as $name => $contents) {
                if (! is_string($contents) || ! $archive->addFromString($name, $contents)) {
                    throw new RuntimeException('Salah satu berkas paket helper gagal dimasukkan ke ZIP.');
                }
            }

            if (! $archive->close()) {
                throw new RuntimeException('Arsip ZIP helper gagal diselesaikan.');
            }
        } catch (Throwable $exception) {
            $archive->close();
            @unlink($archivePath);
            throw $exception;
        }

        return response()->download($archivePath, 'raporpaud-dapodik-helper.zip', [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }
}
