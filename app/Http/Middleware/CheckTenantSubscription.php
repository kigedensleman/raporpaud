<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTenantSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant && ! $tenant->hasActiveSubscription()) {
            abort(403, 'Masa aktif layanan lembaga Anda telah berakhir. Silakan hubungi pengelola aplikasi untuk perpanjangan.');
        }

        return $next($request);
    }
}
