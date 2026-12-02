<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Internal;

use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;

/**
 * Reads a time written as text (rules 7 and 10): `14:30`, `9:05`, `14:30:45` (seconds are dropped,
 * never rounded), the Malagasy and French way, `9h30` or `14h`, and any of them followed by a time
 * zone (`Z`, `+03:00`), which makes it an instant read in Madagascar time.
 *
 * @internal not part of the public API; use `MalagasyTime::fromString()`
 */
final class TimeText
{
    private const string CLOCK_TEXT = '/^(?<hour>[01]?[0-9]|2[0-3])(?::(?<minute>[0-5][0-9])(?::[0-5][0-9])?|h(?<hourMinute>[0-5][0-9])?)$/Di';
    private const string TIME_ZONE_SUFFIX = '/(?:z|(?<sign>[+-])(?<zoneHour>[01][0-9]|2[0-3])(?::?(?<zoneMinute>[0-5][0-9]))?)$/i';
    private const string MINUS = '-';
    private const int MINUTES_PER_HOUR = 60;
    private const int MINUTES_PER_DAY = 1440;

    /**
     * A time written as text, with its time zone if any, moved to Madagascar time.
     *
     * Example: `TimeText::inMadagascar('22:30Z')` returns `['hour' => 1, 'minute' => 30, 'dayShift' => 1]`.
     *
     * @return array{hour: int, minute: int, dayShift: int}|null `dayShift` is -1, 0 or 1 days from the written date; null when the text is not a time
     */
    public static function inMadagascar(string $text): ?array
    {
        $zoned = self::splitZone($text);
        $clock = self::read($zoned['clock']);
        if ($clock === null) {
            return null;
        }
        $shift = $zoned['offset'] === null ? 0 : DateFormats::MADAGASCAR_OFFSET_MINUTES - $zoned['offset'];
        $total = $clock['hour'] * self::MINUTES_PER_HOUR + $clock['minute'] + $shift;
        $dayShift = (int) floor($total / self::MINUTES_PER_DAY);
        $inDay = $total - $dayShift * self::MINUTES_PER_DAY;

        return ['hour' => intdiv($inDay, self::MINUTES_PER_HOUR), 'minute' => $inDay % self::MINUTES_PER_HOUR, 'dayShift' => $dayShift];
    }

    /**
     * The clock text, and the minutes its time zone is ahead of UTC (null without a time zone).
     *
     * @return array{clock: string, offset: int|null}
     */
    private static function splitZone(string $text): array
    {
        if (preg_match(self::TIME_ZONE_SUFFIX, $text, $zone, PREG_OFFSET_CAPTURE) !== 1) {
            return ['clock' => $text, 'offset' => null];
        }
        $clock = substr($text, 0, $zone[0][1]);
        if (!isset($zone['sign'])) {
            return ['clock' => $clock, 'offset' => 0];
        }
        $sign = $zone['sign'][0] === self::MINUS ? -1 : 1;
        $minutes = (int) $zone['zoneHour'][0] * self::MINUTES_PER_HOUR + (int) ($zone['zoneMinute'][0] ?? 0);

        return ['clock' => $clock, 'offset' => $sign * $minutes];
    }

    /**
     * The hour and minute of a time written as text, with no time zone.
     *
     * Example: `TimeText::read('9h30')` returns `['hour' => 9, 'minute' => 30]`.
     *
     * @return array{hour: int, minute: int}|null null when the text is not a time
     */
    private static function read(string $text): ?array
    {
        if (preg_match(self::CLOCK_TEXT, $text, $match) !== 1) {
            return null;
        }
        $minute = ($match['minute'] ?? '') !== '' ? $match['minute'] : ($match['hourMinute'] ?? '');

        return ['hour' => (int) $match['hour'], 'minute' => (int) $minute];
    }
}
