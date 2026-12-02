<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime;

use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;
use Mdgascar\MalagasyIntl\DateTime\Internal\DateStyleMatcher;
use Mdgascar\MalagasyIntl\DateTime\Internal\EpochMilliseconds;
use Mdgascar\MalagasyIntl\DateTime\Internal\TimeText;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * A calendar date written in Malagasy.
 *
 * Example:
 *
 *     MalagasyDate::fromString('2026-11-23')->format();                // '23 Novambra 2026'
 *     MalagasyDate::fromString('2026-11-23')->format(DateStyle::Full); // 'Alatsinainy 23 Novambra 2026'
 *     MalagasyDate::monthName(6);                                      // 'Jona'
 *     MalagasyDate::parse('23 Novambra 2026')->month;                  // 11
 */
final readonly class MalagasyDate
{
    private const string ISO_DATE = '/^(?<year>[0-9]{4})-(?<month>[0-9]{1,2})-(?<day>[0-9]{1,2})(?:[T ](?<time>.+))?$/D';
    /** CLDR pattern letters used by the spec styles; longest first so MMMM wins over MM. */
    private const string PATTERN_TOKEN = '/EEEE|MMMM|MMM|MM|dd|d|y/';
    private const string TWO_DIGITS = '%02d';
    private const string ISO_FORMAT = '!Y-m-d';
    private const string ISO_TEXT = '%04d-%02d-%02d';
    private const string ISO_WEEKDAY = 'N';

    private function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {}

    /**
     * Reads a date written as `YYYY-MM-DD`.
     *
     * Example: `MalagasyDate::fromString('1960-06-26')->month` is `6`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for other text or a day that does not exist, `ErrorCode::OutOfRange` outside years 1–9999
     */
    public static function fromString(string $text): self
    {
        if (preg_match(self::ISO_DATE, trim($text), $match) !== 1) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a date as YYYY-MM-DD.');
        }
        $written = self::checkedDate((int) $match['year'], (int) $match['month'], (int) $match['day'], ErrorCode::InvalidFormat);
        $time = $match['time'] ?? null;
        if ($time === null) {
            return $written;
        }
        $clock = TimeText::inMadagascar($time);
        if ($clock === null) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a date as YYYY-MM-DD, then an optional time with an optional time zone.');
        }

        return $written->plusDays($clock['dayShift']);
    }

    /**
     * Reads a date in any style `format()` writes: `23 Novambra 2026`,
     * `Alatsinainy 23 Novambra 2026`, `2026 Nov 23`, `2026-11-23` or `23/11/2026`. Case and spacing
     * do not matter; day and month may have one digit. With `$style`, only that style is read.
     *
     * Example: `MalagasyDate::parse('23/11/2026')->day` is `23`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for text in no style, a day that
     *                          does not exist or a wrong weekday, `ErrorCode::OutOfRange` outside
     *                          years 1–9999. Without a style, the styles are tried in order and
     *                          the first that reads wins (`5 Mey 12` is 5 May of year 12)
     */
    public static function parse(string $text, ?DateStyle $style = null): self
    {
        $result = self::parseText($text, $style);
        if ($result instanceof MalagasyIntlException) {
            throw $result;
        }

        return $result;
    }

    /**
     * Like `parse()`, but never throws.
     *
     * @return SafeParseResult<self>
     */
    public static function safeParse(mixed $text, ?DateStyle $style = null): SafeParseResult
    {
        if (!\is_string($text)) {
            return SafeParseResult::failure(new MalagasyIntlException(ErrorCode::InvalidType, 'Expected the date as a string.'));
        }
        $result = self::parseText($text, $style);

        return $result instanceof MalagasyIntlException ? SafeParseResult::failure($result) : SafeParseResult::success($result);
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDate::tryParse('30/02/2026')` returns `null`.
     */
    public static function tryParse(mixed $text, ?DateStyle $style = null): ?self
    {
        return self::safeParse($text, $style)->data;
    }

    /**
     * A date from its calendar fields.
     *
     * Example: `MalagasyDate::fromParts(1960, 6, 26)->format(DateStyle::Full)` returns `'Alahady 26 Jona 1960'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` for a day that does not exist or a year outside 1–9999
     */
    public static function fromParts(int $year, int $month, int $day): self
    {
        return self::checkedDate($year, $month, $day, ErrorCode::OutOfRange);
    }

    /**
     * The calendar date of a PHP date, in its own time zone.
     *
     * Example: `MalagasyDate::fromDateTime(new DateTimeImmutable('2026-11-23'))->day` is `23`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` outside years 1–9999
     */
    public static function fromDateTime(\DateTimeInterface $date): self
    {
        return self::fromParts((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'));
    }

    /**
     * The date in Madagascar of a Unix time in milliseconds, such as `Date.now()` in JavaScript.
     *
     * Example: `MalagasyDate::fromMilliseconds(1764000000000)->day` is `24`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` outside 2001 to 2200 (spec date-time rule 11)
     */
    public static function fromMilliseconds(int $milliseconds): self
    {
        return self::fromDateTime(EpochMilliseconds::inMadagascar($milliseconds));
    }

    /**
     * The Malagasy name of a month, 1 (Janoary) to 12 (Desambra).
     *
     * Example: `MalagasyDate::monthName(11, NameWidth::Abbreviated)` returns `'Nov'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` outside 1–12
     */
    public static function monthName(int $month, NameWidth $width = NameWidth::Wide): string
    {
        $names = $width === NameWidth::Wide ? DateFormats::MONTH_NAMES : DateFormats::MONTH_ABBREVIATIONS;

        return $names[self::assertInRange($month, \count(DateFormats::MONTH_NAMES) - 1, 'Month')];
    }

    /**
     * The Malagasy name of a weekday, numbered as in ISO 8601 (Monday 1 … Sunday 7).
     *
     * Example: `MalagasyDate::weekdayName(1)` returns `'Alatsinainy'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` outside 1–7
     */
    public static function weekdayName(int $isoWeekday, NameWidth $width = NameWidth::Wide): string
    {
        $names = $width === NameWidth::Wide ? DateFormats::WEEKDAY_NAMES : DateFormats::WEEKDAY_ABBREVIATIONS;

        return $names[self::assertInRange($isoWeekday, \count(DateFormats::WEEKDAY_NAMES) - 1, 'Weekday')];
    }

    /**
     * Writes the date in Malagasy; `DateStyle::Long` by default.
     *
     * Example: `MalagasyDate::fromString('2026-11-23')->format(DateStyle::Numeric)` returns `'23/11/2026'`.
     */
    public function format(DateStyle $style = DateStyle::DEFAULT): string
    {
        $values = [
            'EEEE' => self::weekdayName($this->isoWeekday()),
            'MMMM' => self::monthName($this->month),
            'MMM' => self::monthName($this->month, NameWidth::Abbreviated),
            'MM' => \sprintf(self::TWO_DIGITS, $this->month),
            'dd' => \sprintf(self::TWO_DIGITS, $this->day),
            'd' => (string) $this->day,
            'y' => (string) $this->year,
        ];
        $pattern = $style->pattern();

        return (string) preg_replace_callback(self::PATTERN_TOKEN, static fn(array $token): string => $values[$token[0]], $pattern);
    }

    /**
     * The date some days later (or earlier), counted on the calendar of UTC so no local time zone can
     * move it. A time zone shifts a date by -1, 0 or 1 days.
     *
     * Example: `MalagasyDate::fromString('2026-11-23')->plusDays(1)` is 24 November 2026.
     *
     * @internal used to read a date written with a time zone; not part of the public API
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` outside years 1–9999
     */
    public function plusDays(int $days): self
    {
        if ($days === 0) {
            return $this;
        }
        $moved = (new \DateTimeImmutable(\sprintf(self::ISO_TEXT, $this->year, $this->month, $this->day), new \DateTimeZone('UTC')))->modify(\sprintf('%+d day', $days));

        return self::checkedDate((int) $moved->format('Y'), (int) $moved->format('n'), (int) $moved->format('j'), ErrorCode::OutOfRange);
    }

    /**
     * ISO 8601 weekday: Monday 1 … Sunday 7.
     *
     * Example: `MalagasyDate::fromString('2026-11-23')->isoWeekday()` returns `1`.
     */
    public function isoWeekday(): int
    {
        $text = \sprintf(self::ISO_TEXT, $this->year, $this->month, $this->day);
        $date = \DateTimeImmutable::createFromFormat(self::ISO_FORMAT, $text, new \DateTimeZone('UTC'));

        return $date === false ? 0 : (int) $date->format(self::ISO_WEEKDAY);
    }

    private static function parseText(string $text, ?DateStyle $style): self|MalagasyIntlException
    {
        if (mb_strlen($text) > DateFormats::MAX_READ_LENGTH) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, \sprintf('Dates are at most %d characters.', DateFormats::MAX_READ_LENGTH));
        }
        $trimmed = trim($text, " \t\n\r\0\x0B\u{00A0}");
        $failure = null;
        foreach ($style === null ? DateStyle::cases() : [$style] as $candidate) {
            $fields = DateStyleMatcher::match($trimmed, $candidate);
            if ($fields === null) {
                continue;
            }
            $date = self::fromMatchedFields($fields);
            if (!$date instanceof MalagasyIntlException) {
                return $date;
            }
            $failure ??= $date;
        }

        return $failure ?? new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a date such as 23 Novambra 2026 or 23/11/2026.');
    }

    /**
     * The calendar checks the fields; a weekday, when written, must be the date's own.
     *
     * @param array{year: int, month: int, day: int, weekday: int|null} $fields
     */
    private static function fromMatchedFields(array $fields): self|MalagasyIntlException
    {
        try {
            $date = self::checkedDate($fields['year'], $fields['month'], $fields['day'], ErrorCode::InvalidFormat);
        } catch (MalagasyIntlException $exception) {
            return $exception;
        }
        if ($fields['weekday'] !== null && $fields['weekday'] !== $date->isoWeekday()) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, 'The weekday does not match the date.');
        }

        return $date;
    }

    private static function checkedDate(int $year, int $month, int $day, ErrorCode $impossibleDate): self
    {
        if ($year < DateFormats::MIN_YEAR || $year > DateFormats::MAX_YEAR) {
            throw new MalagasyIntlException(ErrorCode::OutOfRange, \sprintf('Years go from %d to %d.', DateFormats::MIN_YEAR, DateFormats::MAX_YEAR));
        }
        if (!checkdate($month, $day, $year)) {
            throw new MalagasyIntlException($impossibleDate, 'This day does not exist.');
        }

        return new self($year, $month, $day);
    }

    private static function assertInRange(int $value, int $last, string $what): int
    {
        if ($value < 1 || $value > $last) {
            throw new MalagasyIntlException(ErrorCode::OutOfRange, \sprintf('%s numbers go from 1 to %d.', $what, $last));
        }

        return $value;
    }

    /**
     * Like `fromString()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDate::safeFromString('2026-11-23')->success` is `true`; with '2026-02-30' it is `false`.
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
     * Example: `MalagasyDate::tryFromString('2026-11-23')` returns a `MalagasyDate`; with '2026-02-30' it returns `null`.
     */
    public static function tryFromString(string $text): ?self
    {
        return self::safeFromString($text)->data;
    }

    /**
     * Like `fromParts()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDate::safeFromParts(2026, 11, 23)->success` is `true`; with 2026, 2, 30 it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromParts(int $year, int $month, int $day): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromParts($year, $month, $day));
    }

    /**
     * Like `fromParts()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDate::tryFromParts(2026, 11, 23)` returns a `MalagasyDate`; with 2026, 2, 30 it returns `null`.
     */
    public static function tryFromParts(int $year, int $month, int $day): ?self
    {
        return self::safeFromParts($year, $month, $day)->data;
    }

    /**
     * Like `fromDateTime()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDate::safeFromDateTime(new DateTimeImmutable('2026-11-23'))->success` is `true`; with a date in year 10000 it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromDateTime(\DateTimeInterface $date): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromDateTime($date));
    }

    /**
     * Like `fromDateTime()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDate::tryFromDateTime(new DateTimeImmutable('2026-11-23'))` returns a `MalagasyDate`; with a date in year 10000 it returns `null`.
     */
    public static function tryFromDateTime(\DateTimeInterface $date): ?self
    {
        return self::safeFromDateTime($date)->data;
    }

    /**
     * Like `monthName()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDate::safeMonthName(11)->success` is `true`; with 13 it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeMonthName(int $month, NameWidth $width = NameWidth::Wide): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::monthName($month, $width));
    }

    /**
     * Like `monthName()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDate::tryMonthName(11)` returns `'Novambra'`; with 13 it returns `null`.
     */
    public static function tryMonthName(int $month, NameWidth $width = NameWidth::Wide): ?string
    {
        return self::safeMonthName($month, $width)->data;
    }

    /**
     * Like `weekdayName()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyDate::safeWeekdayName(1)->success` is `true`; with 8 it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeWeekdayName(int $isoWeekday, NameWidth $width = NameWidth::Wide): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::weekdayName($isoWeekday, $width));
    }

    /**
     * Like `weekdayName()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyDate::tryWeekdayName(1)` returns `'Alatsinainy'`; with 8 it returns `null`.
     */
    public static function tryWeekdayName(int $isoWeekday, NameWidth $width = NameWidth::Wide): ?string
    {
        return self::safeWeekdayName($isoWeekday, $width)->data;
    }
}
