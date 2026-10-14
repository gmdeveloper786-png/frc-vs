<?php

namespace App\Http\Middleware;

use App\Models\Permission;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeAccountingIntegration
{
    /** @var array<string, array{ability: string, permission: string}> */
    private const ALLOWLIST = [
        'api.integrations.accounting.v1.branches.index' => [
            'ability' => 'accounting.branches.read',
            'permission' => Permission::READ_ACCOUNTING_BRANCHES,
        ],
        'api.integrations.accounting.v1.services.index' => [
            'ability' => 'accounting.services.read',
            'permission' => Permission::READ_ACCOUNTING_SERVICES,
        ],
        'api.integrations.accounting.v1.enrollments.index' => [
            'ability' => 'accounting.enrollments.read',
            'permission' => Permission::READ_ACCOUNTING_ENROLLMENTS,
        ],
        'api.integrations.accounting.v1.payments.index' => [
            'ability' => 'accounting.payments.read',
            'permission' => Permission::READ_ACCOUNTING_PAYMENTS,
        ],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $routeName = $request->route()?->getName();
        $requiredAccess = is_string($routeName) ? (self::ALLOWLIST[$routeName] ?? null) : null;

        if (! $user?->isAccountingIntegration()
            || ! $token instanceof PersonalAccessToken
            || ! in_array($request->method(), ['GET', 'HEAD'], true)
            || $requiredAccess === null
            || ! $user->tokenCan($requiredAccess['ability'])
            || ! $user->hasPermission($requiredAccess['permission'])
        ) {
            return response()->json([
                'message' => 'Forbidden. This integration credential is not authorized for this endpoint.',
            ], 403);
        }

        return $next($request);
    }
}
