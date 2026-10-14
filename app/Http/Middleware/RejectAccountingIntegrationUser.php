<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectAccountingIntegrationUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAccountingIntegration()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'This integration identity is restricted to approved accounting endpoints.',
                ], 403);
            }

            abort(403, 'This integration identity is restricted to approved accounting endpoints.');
        }

        return $next($request);
    }
}
