<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime;

use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;

/**
 * A date and a time of day, written in Malagasy: the date in a style, then the time in words.
 *
 * Example:
 *
 *     MalagasyDateTime::fromString('2026-11-23T14:30')->spell();
 *     // "23 Novambra 2026 amin'ny roa sy telopolo minitra tolakandro"
 */
final readonly class MalagasyDateTime
{
    /** Rule 9: an ISO date, then T or a space, then the time. */
    private const string DATE_TIME_TEXT = '/^(?<date>[0-9]{4}-[0-9]{2}-[0-9]{2})[T ](?<time>[0-9]{1,2}:[0-9]{2})$/D';
    private const string DATE_PLACE = '{1}';
    private const string TIME_PLACE = '{0}';

    private function __construct(
        public MalagasyDate $date,
        public MalagasyTime $time,
    ) {}

    /**
     * Reads `YYYY-MM-DDTHH:MM` (a space may replace the `T`).
     *
     * Example: `MalagasyDateTime::fromString('2026-11-23 07:15')->time->hour` is `7`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for other text or a day that does not exist, `ErrorCode::OutOfRange` outside years 1–9999
     */
    public static function fromString(string $text): self
    {
        if (preg_match(self::DATE_TIME_TEXT, $text, $match) !== 1) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a date and a time as YYYY-MM-DDTHH:MM.');
        }

        return new self(MalagasyDate::fromString($match['date']), MalagasyTime::fromString($match['time']));
    }

    /**
     * A date and a time from a checked date and a checked time.
     *
     * Example: `MalagasyDateTime::fromParts(MalagasyDate::fromParts(2026, 11, 23), MalagasyTime::fromParts(14, 30))`.
     */
    public static function fromParts(MalagasyDate $date, MalagasyTime $time): self
    {
        return new self($date, $time);
    }

    /**
     * The date and the time of a PHP date, in its own time zone.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` outside years 1–9999
     */
    public static function fromDateTime(\DateTimeInterface $dateTime): self
    {
        return new self(MalagasyDate::fromDateTime($dateTime), MalagasyTime::fromDateTime($dateTime));
    }

    /**
     * The date in `$style`, then the time in words.
     *
     * Example: `MalagasyDateTime::fromString('2026-11-23T14:30')->spell(DateStyle::Full)` returns
     * `"Alatsinainy 23 Novambra 2026 amin'ny roa sy telopolo minitra tolakandro"`.
     */
    public function spell(DateStyle $style = DateStyle::DEFAULT): string
    {
        return str_replace([self::DATE_PLACE, self::TIME_PLACE], [$this->date->format($style), $this->time->spell()], DateFormats::DATE_TIME_PATTERN);
    }
}
