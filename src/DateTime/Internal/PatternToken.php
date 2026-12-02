<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Internal;

/**
 * A CLDR pattern letter used by the spec date styles.
 *
 * @internal not part of the public API
 */
enum PatternToken: string
{
    /** Longest first, so `MMMM` wins over `MM`. */
    public const string ALTERNATION = 'EEEE|MMMM|MMM|MM|dd|d|y';
    public const string REGEX = '/' . self::ALTERNATION . '/';

    case WeekdayName = 'EEEE';
    case MonthName = 'MMMM';
    case MonthAbbreviation = 'MMM';
    case MonthTwoDigits = 'MM';
    case DayTwoDigits = 'dd';
    case Day = 'd';
    case Year = 'y';
}
