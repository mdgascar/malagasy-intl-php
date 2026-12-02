<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime;

use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;
use Mdgascar\MalagasyIntl\DateTime\Internal\EpochMilliseconds;
use Mdgascar\MalagasyIntl\DateTime\Internal\TimeText;
use Mdgascar\MalagasyIntl\DateTime\Internal\UtcCalendar;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Internal\Outcome;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * A date and a time of day, written in Malagasy: the date in a style, then the time in words.
 *
 * Example:
 *
 *     MalagasyDateTime::fromString('2026-11-23T14:30')->spell();
 *     // "23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro"
 */
final readonly class MalagasyDateTime
{
    /** Rule 9: an ISO date, then T or a space, then the time. */
    private const string DATE_TIME_TEXT = '/^(?<date>[0-9]{4}-[0-9]{1,2}-[0-9]{1,2})[T ](?<time>.+)$/D';
    private const string APOSTROPHES = "['‘’ʼ`´]";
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
        if (preg_match(self::DATE_TIME_TEXT, trim($text), $match) !== 1) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a date and a time as YYYY-MM-DDTHH:MM, with optional seconds.');
        }

        $clock = TimeText::inMadagascar($match['time']);
        if ($clock === null) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a date and a time as YYYY-MM-DDTHH:MM, with optional seconds and time zone.');
        }

        $written = MalagasyDate::fromString($match['date']);
        $date = MalagasyDate::fromDateTime(UtcCalendar::shift($written->year, $written->month, $written->day, $clock['dayShift']));

        return new self($date, MalagasyTime::fromParts($clock['hour'], $clock['minute']));
    }

    /**
     * The date and the time in Madagascar of a Unix time in milliseconds, such as `Date.now()` in JavaScript.
     *
     * Example: `MalagasyDateTime::fromMilliseconds(1764000000000)->time->hour` is `19`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` outside 2001 to 2200 (spec date-time rule 11)
     */
    public static function fromMilliseconds(int $milliseconds): self
    {
        return self::fromDateTime(EpochMilliseconds::inMadagascar($milliseconds));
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
     * Reads a date and a time as `spell()` writes them: a date in any style, then `amin'ny` and
     * the time in words (spec date-time rule 12). With `$style`, only that date style is read.
     *
     * Example: `MalagasyDateTime::parse("23 Novambra 2026 amin'ny roa ora tolakandro")->time->hour` is `14`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for text with no date, no time or no `amin'ny`
     */
    public static function parse(string $text, ?DateStyle $style = null): self
    {
        $marker = self::timeMarker();
        if (preg_match($marker, $text, $match, PREG_OFFSET_CAPTURE) !== 1) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, "Expected a date and a time such as 23 Novambra 2026 amin'ny roa ora tolakandro.");
        }
        $at = $match[0][1];

        return new self(MalagasyDate::parse(substr($text, 0, $at), $style), MalagasyTime::parse(substr($text, $at)));
    }

    /**
     * Like `parse()`, but never throws.
     *
     * Example: `MalagasyDateTime::safeParse('23 Novambra 2026')->success` is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeParse(mixed $text, ?DateStyle $style = null): SafeParseResult
    {
        if (!\is_string($text)) {
            return SafeParseResult::failure(Outcome::notAString('date and time'));
        }

        return SafeParseResult::attempt(static fn(): self => self::parse($text, $style));
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDateTime::tryParse('23 Novambra 2026')` returns `null`.
     */
    public static function tryParse(mixed $text, ?DateStyle $style = null): ?self
    {
        return self::safeParse($text, $style)->data;
    }

    private static function timeMarker(): string
    {
        $prefix = str_replace("'", self::APOSTROPHES, preg_quote(DateFormats::TIME_PREFIX, '/'));

        return '/\\s' . $prefix . '(?=\\s|$)/iu';
    }

    /**
     * The date in `$style`, then the time in words.
     *
     * Example: `MalagasyDateTime::fromString('2026-11-23T14:30')->spell(DateStyle::Full)` returns
     * `"Alatsinainy 23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro"`.
     */
    public function spell(DateStyle $style = DateStyle::DEFAULT): string
    {
        return str_replace([self::DATE_PLACE, self::TIME_PLACE], [$this->date->format($style), $this->time->spell()], DateFormats::DATE_TIME_PATTERN);
    }

    /**
     * Like `fromString()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDateTime::safeFromString('2026-11-23T14:30')->success` is `true`; with '2026-11-23' it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromString(string $text): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromString($text));
    }

    /**
     * Like `fromString()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDateTime::tryFromString('2026-11-23T14:30')` returns a `MalagasyDateTime`; with '2026-11-23' it returns `null`.
     */
    public static function tryFromString(string $text): ?self
    {
        return self::safeFromString($text)->data;
    }

    /**
     * Like `fromDateTime()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDateTime::safeFromDateTime(new DateTimeImmutable('2026-11-23 14:30'))->success` is `true`; with a date in year 10000 it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromDateTime(\DateTimeInterface $dateTime): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromDateTime($dateTime));
    }

    /**
     * Like `fromDateTime()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDateTime::tryFromDateTime(new DateTimeImmutable('2026-11-23 14:30'))` returns a `MalagasyDateTime`; with a date in year 10000 it returns `null`.
     */
    public static function tryFromDateTime(\DateTimeInterface $dateTime): ?self
    {
        return self::safeFromDateTime($dateTime)->data;
    }
}
