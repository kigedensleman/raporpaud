<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatedMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user();
        if (! $member) {
            return redirect()->route('member.login');
        }

        abort_unless($member->is_active && $member->role === 'tenant_admin', 403);

        return $next($request);
    }
}
