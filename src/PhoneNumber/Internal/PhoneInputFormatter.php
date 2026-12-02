<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\PhoneNumber\Internal;

use Mdgascar\MalagasyIntl\PhoneNumber\Generated\NumberingPlan;

/**
 * Groups the text of a phone field as the user types it (spec phone-number rule 6).
 *
 * @internal not part of the public API; use `PhoneNumber::formatInput()`
 */
final class PhoneInputFormatter
{
    private const string NOT_A_DIGIT = '/[^0-9]/';
    private const string INTERNATIONAL_MARK = '+';
    private const string SPACE = ' ';

    /**
     * Example: `PhoneInputFormatter::format('+261341')` returns `'+261 34 1'`.
     */
    public static function format(string $text): string
    {
        $digits = (string) preg_replace(self::NOT_A_DIGIT, '', $text);
        $isInternational = str_starts_with(ltrim($text), self::INTERNATIONAL_MARK);
        if ($isInternational && str_starts_with($digits, NumberingPlan::COUNTRY_CODE)) {
            return self::withCountryCode(substr($digits, \strlen(NumberingPlan::COUNTRY_CODE)));
        }
        if ($isInternational) {
            return self::INTERNATIONAL_MARK . $digits;
        }
        if (str_starts_with($digits, NumberingPlan::TRUNK_PREFIX)) {
            return NumberingPlan::TRUNK_PREFIX . self::groupNational(substr($digits, \strlen(NumberingPlan::TRUNK_PREFIX)));
        }

        return self::groupNational($digits);
    }

    private static function withCountryCode(string $nationalDigits): string
    {
        $national = self::groupNational($nationalDigits);

        return self::INTERNATIONAL_MARK . NumberingPlan::COUNTRY_CODE . ($national === '' ? '' : self::SPACE . $national);
    }

    private static function groupNational(string $digits): string
    {
        return NationalNumberGrouper::group(substr($digits, 0, NationalNumberGrouper::length()));
    }
}
