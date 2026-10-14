<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class DenyAccountingIntegrationTokenOutsideAllowlist
{
    /** @var array<string, true> */
    private const ALLOWED_ROUTES = [
        'api.integrations.accounting.v1.branches.index' => true,
        'api.integrations.accounting.v1.services.index' => true,
        'api.integrations.accounting.v1.enrollments.index' => true,
        'api.integrations.accounting.v1.payments.index' => true,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $bearerToken = $request->bearerToken();

        if (! is_string($bearerToken) || $bearerToken === '') {
            return $next($request);
        }

        $accessToken = PersonalAccessToken::findToken($bearerToken);
        $tokenable = $accessToken?->tokenable;

        if (! $tokenable instanceof User || ! $tokenable->isAccountingIntegration()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $isAllowedRead = in_array($request->method(), ['GET', 'HEAD'], true)
            && is_string($routeName)
            && isset(self::ALLOWED_ROUTES[$routeName]);

        if (! $isAllowedRead) {
            return response()->json([
                'message' => 'This integration credential is not authorized for this endpoint.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
