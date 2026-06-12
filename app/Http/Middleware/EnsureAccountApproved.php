<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->is_approved,
            403,
            'Your account is waiting for System Admin approval.'
        );

        return $next($request);
    }
}
