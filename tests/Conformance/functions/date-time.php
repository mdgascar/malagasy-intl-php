<?php

declare(strict_types=1);

use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\DateTime\NameWidth;

/**
 * Arguments arrive untyped from YAML on purpose: wrong types fail with TypeError and unknown
 * style or width names with ValueError, which this port reports as INVALID_TYPE (docs/adr/0002).
 */
$toDate = static fn(mixed $date): MalagasyDate => match (true) {
    // @phpstan-ignore argument.type, argument.type, argument.type
    is_array($date) => MalagasyDate::fromParts($date['year'], $date['month'], $date['day']),
    is_int($date) => MalagasyDate::fromMilliseconds($date),
    // @phpstan-ignore argument.type
    default => MalagasyDate::fromString($date),
};

return [
    'formatDate' => static fn(mixed $date, ?string $style = null): string => $toDate($date)
        ->format($style === null ? DateStyle::DEFAULT : DateStyle::from($style)),
    'monthName' => static fn(mixed $month, ?string $width = null): string => MalagasyDate::monthName(
        // @phpstan-ignore argument.type
        $month,
        $width === null ? NameWidth::Wide : NameWidth::from($width),
    ),
    'weekdayName' => static fn(mixed $weekday, ?string $width = null): string => MalagasyDate::weekdayName(
        // @phpstan-ignore argument.type
        $weekday,
        $width === null ? NameWidth::Wide : NameWidth::from($width),
    ),
    'parseDate' => static function (mixed $text, ?string $style = null): array {
        // @phpstan-ignore argument.type
        $date = MalagasyDate::parse($text, $style === null ? null : DateStyle::from($style));

        return ['year' => $date->year, 'month' => $date->month, 'day' => $date->day];
    },
    'spellTime' => static fn(mixed $time): string => (match (true) {
        // @phpstan-ignore argument.type, argument.type
        is_array($time) => MalagasyTime::fromParts($time['hour'], $time['minute']),
        is_int($time) => MalagasyTime::fromMilliseconds($time),
        // @phpstan-ignore argument.type
        default => MalagasyTime::fromString($time),
    })->spell(),
    'parseTime' => static function (mixed $text): array {
        // @phpstan-ignore argument.type
        $time = MalagasyTime::parse($text);

        return ['hour' => $time->hour, 'minute' => $time->minute];
    },
    'spellDateTime' => static function (mixed $value, ?string $style = null): string {
        $dateTime = match (true) {
            is_array($value) => MalagasyDateTime::fromParts(
                // @phpstan-ignore argument.type, argument.type, argument.type
                MalagasyDate::fromParts($value['year'], $value['month'], $value['day']),
                // @phpstan-ignore argument.type, argument.type
                MalagasyTime::fromParts($value['hour'], $value['minute']),
            ),
            is_int($value) => MalagasyDateTime::fromMilliseconds($value),
            // @phpstan-ignore argument.type
            default => MalagasyDateTime::fromString($value),
        };

        return $dateTime->spell($style === null ? DateStyle::DEFAULT : DateStyle::from($style));
    },
    'parseDateTime' => static function (mixed $text, ?string $style = null): array {
        // @phpstan-ignore argument.type
        $dateTime = MalagasyDateTime::parse($text, $style === null ? null : DateStyle::from($style));

        return [
            'year' => $dateTime->date->year,
            'month' => $dateTime->date->month,
            'day' => $dateTime->date->day,
            'hour' => $dateTime->time->hour,
            'minute' => $dateTime->time->minute,
        ];
    },
];
