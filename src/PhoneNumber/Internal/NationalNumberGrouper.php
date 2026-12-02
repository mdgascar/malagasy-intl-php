<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\PhoneNumber\Internal;

use Mdgascar\MalagasyIntl\PhoneNumber\Generated\NumberingPlan;

/**
 * Splits national digits into the groups of the numbering plan.
 *
 * @internal not part of the public API
 */
final class NationalNumberGrouper
{
    private const string GROUP_SEPARATOR = ' ';

    /**
     * The digits in groups, with no empty group, so a number being typed is grouped as far as it goes.
     *
     * Example: `NationalNumberGrouper::group('34123')` returns `'34 12 3'`.
     */
    public static function group(string $nationalNumber): string
    {
        $groups = [];
        $start = 0;
        foreach (NumberingPlan::GROUPING as $size) {
            $groups[] = substr($nationalNumber, $start, $size);
            $start += $size;
        }

        return implode(self::GROUP_SEPARATOR, array_filter($groups, static fn(string $group): bool => $group !== ''));
    }

    /**
     * The most digits a national number has.
     *
     * Example: `NationalNumberGrouper::length()` returns `9`.
     */
    public static function length(): int
    {
        return array_sum(NumberingPlan::GROUPING);
    }
}
