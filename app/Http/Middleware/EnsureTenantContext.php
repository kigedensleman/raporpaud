<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\EnsureTenant as BaseEnsureTenant;

class EnsureTenantContext extends BaseEnsureTenant
{
    public function handle(Request $request, Closure $next): mixed
    {
        return parent::handle($request, function ($request) use ($next) {
            $response = $next($request);
            // (Opsional) Aktifkan kalau mau lihat header tenant di browser:
            // if (app()->environment('local')) {
            //     $response->headers->set('X-Tenant-ID', auth()->user()?->tenant_id ?? 'none');
            // }
            return $response;
        });
    }
}