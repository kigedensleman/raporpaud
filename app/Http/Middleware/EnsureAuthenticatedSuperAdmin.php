<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatedSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user();
        if (! $admin) {
            return redirect('/admin/login');
        }

        abort_unless($admin->is_active && $admin->role === 'super_admin', 403);

        return $next($request);
    }
}
