<?php

declare(strict_types=1);

namespace App\Support;

final class PakistaniNic
{
    public const REGEX = '/^\d{5}-?\d{7}-?\d$/';

    public const MESSAGE = 'NIC must be a valid 13-digit Pakistani CNIC (e.g. 42301-5689756-5).';

    public static function isValid(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        return preg_match(self::REGEX, trim($value)) === 1;
    }

    /**
     * Normalize 13-digit CNIC (with or without dashes) to XXXXX-XXXXXXX-X.
     * Returns trimmed original string if it does not match 13 digits.
     */
    public static function normalize(string $value): string
    {
        $trimmed = trim($value);
        if (! self::isValid($trimmed)) {
            return $trimmed;
        }

        $digits = str_replace('-', '', $trimmed);

        return substr($digits, 0, 5) . '-' . substr($digits, 5, 7) . '-' . substr($digits, 12, 1);
    }
}
