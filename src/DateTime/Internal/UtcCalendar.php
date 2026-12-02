<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Internal;

/**
 * Calendar arithmetic on the calendar of UTC, so no local time zone can move a date.
 *
 * @internal not part of the public API
 */
final class UtcCalendar
{
    private const string ZONE = 'UTC';
    private const string DATE_TEXT = '%04d-%02d-%02d';
    private const string DAYS_MODIFIER = '%+d day';
    private const string ISO_WEEKDAY = 'N';

    /**
     * The date some days later (or earlier).
     *
     * Example: `UtcCalendar::shift(2026, 11, 23, 1)->format('j')` returns `'24'`.
     */
    public static function shift(int $year, int $month, int $day, int $days): \DateTimeImmutable
    {
        return self::midnight($year, $month, $day)->modify(\sprintf(self::DAYS_MODIFIER, $days));
    }

    /**
     * ISO 8601 weekday of a date that exists: Monday 1 … Sunday 7.
     *
     * Example: `UtcCalendar::isoWeekday(2026, 11, 23)` returns `1`.
     */
    public static function isoWeekday(int $year, int $month, int $day): int
    {
        return (int) self::midnight($year, $month, $day)->format(self::ISO_WEEKDAY);
    }

    private static function midnight(int $year, int $month, int $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable(\sprintf(self::DATE_TEXT, $year, $month, $day), new \DateTimeZone(self::ZONE));
    }
}
