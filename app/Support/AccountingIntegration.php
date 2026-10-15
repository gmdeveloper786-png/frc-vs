<?php

namespace App\Support;

/**
 * The single, restricted identity and token used by the FRC Accounting
 * software. Shared by the provisioning command and the dedicated guard.
 */
final class AccountingIntegration
{
    public const IDENTITY_EMAIL = 'frc-accounting-integration@localhost.invalid';

    public const TOKEN_NAME = 'frc-accounting-integration';

    /** @var list<string> Read-only abilities a token may carry; nothing else is accepted. */
    public const ABILITIES = [
        'accounting.branches.read',
        'accounting.services.read',
        'accounting.enrollments.read',
        'accounting.payments.read',
    ];

    public const MAX_STANDARD_DAYS = 365;

    /** Five years; issued only with --allow-long-lived. */
    public const MAX_LIFETIME_DAYS = 1825;
}
