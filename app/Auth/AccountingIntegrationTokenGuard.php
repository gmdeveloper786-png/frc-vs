<?php

namespace App\Auth;

use App\Models\User;
use App\Support\AccountingIntegration;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Dedicated bearer-token guard for the FRC Accounting integration routes only.
 *
 * Ordinary API routes keep `auth:sanctum`, whose global expiration
 * (SANCTUM_TOKEN_EXPIRATION) still limits every other token. This guard
 * accepts nothing but the designated integration token and relies on that
 * token's own expires_at, which the provisioning command caps at 1825 days.
 */
class AccountingIntegrationTokenGuard
{
    public function __invoke(Request $request): ?User
    {
        $plainTextToken = $request->bearerToken();
        if (! is_string($plainTextToken) || $plainTextToken === '') {
            return null;
        }

        $token = PersonalAccessToken::findToken($plainTextToken);
        if (! $token instanceof PersonalAccessToken || ! $this->isIntegrationToken($token)) {
            return null;
        }

        $user = $token->tokenable;
        if (! $user instanceof User
            || $user->email !== AccountingIntegration::IDENTITY_EMAIL
            || $user->status !== 'active'
            || ! $user->isAccountingIntegration()
        ) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();

        return $user->withAccessToken($token);
    }

    private function isIntegrationToken(PersonalAccessToken $token): bool
    {
        // A token without its own expiry, past it, or issued for longer than five years is never accepted.
        if ($token->name !== AccountingIntegration::TOKEN_NAME || $token->expires_at === null || $token->expires_at->isPast()) {
            return false;
        }
        if ($token->created_at === null || $token->expires_at->gt($token->created_at->copy()->addDays(AccountingIntegration::MAX_LIFETIME_DAYS)->addMinute())) {
            return false;
        }

        // Only the approved read abilities; a wildcard or any other ability disqualifies the token.
        $abilities = $token->abilities ?? [];

        return $abilities !== [] && array_diff($abilities, AccountingIntegration::ABILITIES) === [];
    }
}
