<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Core\Tenant;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DapodikHelperInstallerDownloadController extends Controller
{
    public function __invoke(Request $request, Tenant $tenant): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && app(\App\Services\TenantMembershipAuthorizer::class)->allows($user, $tenant, ['tenant_admin']), 404);
        app(\App\Services\TenantProductAccess::class)->abortUnlessCanDownload($tenant);

        // Keep the installer outside the public web root. The local disk points
        // to storage/app/private in this application.
        $installerPath = storage_path('app/private/dapodik-helper/RaporPAUD-DapodikHelper-Setup.exe');
        abort_unless(is_file($installerPath) && is_readable($installerPath), 404, 'Installer helper belum dipasang di server.');

        return response()->download($installerPath, 'RaporPAUD-DapodikHelper-Setup.exe', [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
