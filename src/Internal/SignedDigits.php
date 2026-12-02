<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Internal;

/**
 * The minus sign of decimal digit text such as `-1500.5`.
 *
 * @internal not part of the public API
 */
final class SignedDigits
{
    private const string MINUS = '-';

    /**
     * Example: `SignedDigits::isNegative('-1500')` is `true`.
     */
    public static function isNegative(string $digits): bool
    {
        return str_starts_with($digits, self::MINUS);
    }

    /**
     * The digits without their minus sign.
     *
     * Example: `SignedDigits::magnitude('-1500')` returns `'1500'`.
     */
    public static function magnitude(string $digits): string
    {
        return self::isNegative($digits) ? substr($digits, \strlen(self::MINUS)) : $digits;
    }

    /**
     * The digits with a minus sign in front.
     *
     * Example: `SignedDigits::negate('1500')` returns `'-1500'`.
     */
    public static function negate(string $magnitude): string
    {
        return self::MINUS . $magnitude;
    }
}
