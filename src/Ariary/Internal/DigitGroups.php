<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary\Internal;

use Mdgascar\MalagasyIntl\Ariary\Generated\CurrencyFormat;

/**
 * Splits whole digits into groups of thousands.
 *
 * @internal not part of the public API
 */
final class DigitGroups
{
    /**
     * Example: `DigitGroups::group('1500', ' ')` returns `'1 500'`.
     */
    public static function group(string $digits, string $separator): string
    {
        $groups = array_map(strrev(...), array_reverse(str_split(strrev($digits), CurrencyFormat::GROUP_SIZE)));

        return implode($separator, $groups);
    }
}
