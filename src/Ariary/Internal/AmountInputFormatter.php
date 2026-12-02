<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary\Internal;

use Mdgascar\MalagasyIntl\Internal\DigitText;
use Mdgascar\MalagasyIntl\Internal\ExactDecimal;

/**
 * Groups the text of an amount field as the user types it (spec ariary rule 7).
 *
 * @internal not part of the public API; use `Ariary::formatInput()`
 */
final class AmountInputFormatter
{
    /**
     * Digits grouped by thousands, the decimal separator kept, everything else dropped.
     *
     * Example: `AmountInputFormatter::format('Ar 1500,', "\u{00A0}", ',')` returns `"1\u{00A0}500,"`.
     */
    public static function format(string $text, string $grouping, string $decimal): string
    {
        $at = strpos($text, $decimal);
        if ($at === false) {
            $digits = DigitText::only($text);

            return $digits === '' ? '' : self::group($digits, $grouping);
        }
        $whole = self::group(DigitText::only(substr($text, 0, $at)), $grouping);

        return $whole . $decimal . DigitText::only(substr($text, $at + \strlen($decimal)));
    }

    private static function group(string $digits, string $grouping): string
    {
        return DigitGroups::group(ExactDecimal::significantDigits($digits), $grouping);
    }
}
