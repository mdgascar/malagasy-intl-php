<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary\Internal;

use Mdgascar\MalagasyIntl\Ariary\Generated\CurrencyFormat;

/**
 * Groups the text of an amount field as the user types it (spec ariary rule 7).
 *
 * @internal not part of the public API; use `Ariary::formatInput()`
 */
final class AmountInputFormatter
{
    private const string NOT_A_DIGIT = '/[^0-9]/';
    private const string LEADING_ZEROS = '/^0+/';
    private const string ZERO = '0';

    /**
     * Digits grouped by thousands, the decimal separator kept, everything else dropped.
     *
     * Example: `AmountInputFormatter::format('Ar 1500,', "\u{00A0}", ',')` returns `"1\u{00A0}500,"`.
     */
    public static function format(string $text, string $grouping, string $decimal): string
    {
        $at = strpos($text, $decimal);
        if ($at === false) {
            $digits = self::onlyDigits($text);

            return $digits === '' ? '' : self::group(self::significantDigits($digits), $grouping);
        }
        $whole = self::group(self::significantDigits(self::onlyDigits(substr($text, 0, $at))), $grouping);

        return $whole . $decimal . self::onlyDigits(substr($text, $at + \strlen($decimal)));
    }

    /** The digits without leading zeros, `0` when only zeros were typed. */
    private static function significantDigits(string $digits): string
    {
        $significant = (string) preg_replace(self::LEADING_ZEROS, '', $digits);

        return $significant === '' ? self::ZERO : $significant;
    }

    private static function group(string $digits, string $grouping): string
    {
        $groups = array_map(strrev(...), array_reverse(str_split(strrev($digits), CurrencyFormat::GROUP_SIZE)));

        return implode($grouping, $groups);
    }

    private static function onlyDigits(string $text): string
    {
        return (string) preg_replace(self::NOT_A_DIGIT, '', $text);
    }
}
