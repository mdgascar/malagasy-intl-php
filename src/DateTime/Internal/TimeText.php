<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Internal;

/**
 * Reads a time written as text (rule 7): `14:30`, `9:05`, `14:30:45` (seconds are dropped, never
 * rounded) and the Malagasy and French way, `9h30` or `14h`.
 *
 * @internal not part of the public API; use `MalagasyTime::fromString()`
 */
final class TimeText
{
    /** Why a time zone is refused: the local time it means cannot be guessed. */
    public const string TIME_ZONE_MESSAGE = 'Time zones are not read: pass a DateTimeInterface, or write the time without the zone.';

    private const string CLOCK_TEXT = '/^(?<hour>[01]?[0-9]|2[0-3])(?::(?<minute>[0-5][0-9])(?::[0-5][0-9])?|h(?<hourMinute>[0-5][0-9])?)$/Di';
    private const string TIME_ZONE_SUFFIX = '/(?:z|[+-][0-9]{2}(?::?[0-9]{2})?)$/i';

    /**
     * The hour and minute of a time written as text.
     *
     * Example: `TimeText::read('9h30')` returns `['hour' => 9, 'minute' => 30]`.
     *
     * @return array{hour: int, minute: int}|null null when the text is not a time
     */
    public static function read(string $text): ?array
    {
        if (preg_match(self::CLOCK_TEXT, $text, $match) !== 1) {
            return null;
        }
        $minute = ($match['minute'] ?? '') !== '' ? $match['minute'] : ($match['hourMinute'] ?? '');

        return ['hour' => (int) $match['hour'], 'minute' => (int) $minute];
    }

    /**
     * Whether a time text ends with a time zone (`Z`, `+03:00`).
     *
     * Example: `TimeText::hasTimeZone('14:30:00Z')` is `true`.
     */
    public static function hasTimeZone(string $text): bool
    {
        return preg_match(self::TIME_ZONE_SUFFIX, $text) === 1;
    }

    /** The message for a time text that could not be read. */
    public static function failureMessage(string $text, string $expected): string
    {
        return self::hasTimeZone($text) ? self::TIME_ZONE_MESSAGE : $expected;
    }
}
