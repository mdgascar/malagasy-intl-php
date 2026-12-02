<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime;

use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;
use Mdgascar\MalagasyIntl\DateTime\Internal\EpochMilliseconds;
use Mdgascar\MalagasyIntl\DateTime\Internal\SpelledTimeIndex;
use Mdgascar\MalagasyIntl\DateTime\Internal\TimeText;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Internal\Outcome;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\NumberWords\Internal\WordsNormaliser;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * A time of day said in Malagasy.
 *
 * Example:
 *
 *     MalagasyTime::fromString('14:30')->spell();               // "amin'ny roa ora sy telopolo minitra tolakandro"
 *     MalagasyTime::parse("amin'ny fito ora maraina")->hour;        // 7
 */
final readonly class MalagasyTime
{
    private const int HOURS_PER_DAY = 24;
    private const int HOURS_ON_THE_CLOCK = 12;
    private const int MINUTES_PER_HOUR = 60;
    private const string HOUR_FORMAT = 'G';
    private const string MINUTE_FORMAT = 'i';
    private const string WORD_SEPARATOR = ' ';
    private const string NOT_A_CLOCK_TIME = 'Expected a time as HH:MM, HH:MM:SS or 9h30, optionally with a time zone.';
    private const string NOT_SPELLED_TIME = "Expected a time such as amin'ny roa ora sy telopolo minitra tolakandro.";

    private function __construct(
        public int $hour,
        public int $minute,
    ) {}

    /**
     * Reads a time written as `HH:MM` (the hour may have one digit).
     *
     * Example: `MalagasyTime::fromString('07:15')->minute` is `15`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for other text
     */
    public static function fromString(string $text): self
    {
        $clock = TimeText::inMadagascar(trim($text));
        if ($clock === null) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, self::NOT_A_CLOCK_TIME);
        }

        return new self($clock['hour'], $clock['minute']);
    }

    /**
     * The time in Madagascar of a Unix time in milliseconds, such as `Date.now()` in JavaScript.
     *
     * Example: `MalagasyTime::fromMilliseconds(1764000000000)->hour` is `19`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` outside 2001 to 2200 (spec date-time rule 11)
     */
    public static function fromMilliseconds(int $milliseconds): self
    {
        return self::fromDateTime(EpochMilliseconds::inMadagascar($milliseconds));
    }

    /**
     * A time from its hour (0–23) and minute (0–59).
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` outside those
     */
    public static function fromParts(int $hour, int $minute): self
    {
        if (!self::isBelow($hour, self::HOURS_PER_DAY) || !self::isBelow($minute, self::MINUTES_PER_HOUR)) {
            throw new MalagasyIntlException(ErrorCode::OutOfRange, 'Hours go from 0 to 23 and minutes from 0 to 59.');
        }

        return new self($hour, $minute);
    }

    /**
     * The time of a PHP date, in its own time zone.
     */
    public static function fromDateTime(\DateTimeInterface $time): self
    {
        return new self((int) $time->format(self::HOUR_FORMAT), (int) $time->format(self::MINUTE_FORMAT));
    }

    /**
     * Reads a time said in Malagasy, as `spell()` says it, in any case and spacing, with or
     * without `amin'ny`.
     *
     * Example: `MalagasyTime::parse("amin'ny roa ora sy telopolo minitra tolakandro")->hour` is `14`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for anything else
     */
    public static function parse(string $text): self
    {
        return Outcome::orThrow(self::parseText($text));
    }

    /**
     * Like `parse()`, but never throws.
     *
     * @return SafeParseResult<self>
     */
    public static function safeParse(mixed $text): SafeParseResult
    {
        if (!\is_string($text)) {
            return SafeParseResult::failure(Outcome::notAString('time'));
        }

        return Outcome::toResult(self::parseText($text));
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     */
    public static function tryParse(mixed $text): ?self
    {
        return self::safeParse($text)->data;
    }

    /**
     * The time in Malagasy words: `amin'ny`, the hour on a 12-hour clock, the minutes counted with
     * `minitra`, then the part of the day.
     *
     * Example: `MalagasyTime::fromString('17:45')->spell()` returns `"amin'ny dimy ora sy dimy amby efapolo minitra tolakandro"`.
     */
    public function spell(): string
    {
        $onTheClock = $this->hour % self::HOURS_ON_THE_CLOCK;
        $words = [
            DateFormats::TIME_PREFIX,
            NumberWords::spell($onTheClock === 0 ? self::HOURS_ON_THE_CLOCK : $onTheClock),
            DateFormats::TIME_HOUR_WORD,
            self::spellMinutes($this->minute),
            DateFormats::DAY_PARTS[$this->hour],
        ];

        return implode(self::WORD_SEPARATOR, array_filter($words, static fn(string $word): bool => $word !== ''));
    }

    /** Rule 7: the minutes after the hour, counted: "sy dimy minitra"; nothing on the hour. */
    private static function spellMinutes(int $minute): string
    {
        return $minute === 0 ? '' : implode(self::WORD_SEPARATOR, [DateFormats::TIME_AFTER, NumberWords::spell($minute), DateFormats::TIME_MINUTE_WORD]);
    }

    private static function parseText(string $text): self|MalagasyIntlException
    {
        if (mb_strlen($text) > DateFormats::MAX_TIME_READ_LENGTH) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, \sprintf('Times are at most %d characters.', DateFormats::MAX_TIME_READ_LENGTH));
        }

        return self::spelledTimes()[self::normaliseText($text)]
            ?? new MalagasyIntlException(ErrorCode::InvalidFormat, self::NOT_SPELLED_TIME);
    }

    /** Case, apostrophes and spacing do not change the time, and "amin'ny" may be left out. */
    private static function normaliseText(string $text): string
    {
        $words = WordsNormaliser::plainSpelling($text);

        return str_starts_with($words, DateFormats::TIME_PREFIX . self::WORD_SEPARATOR) ? $words : DateFormats::TIME_PREFIX . self::WORD_SEPARATOR . $words;
    }

    private static function isBelow(int $value, int $limit): bool
    {
        return $value >= 0 && $value < $limit;
    }

    /**
     * Every time of the day by its words, built once.
     *
     * @return array<string, self>
     */
    private static function spelledTimes(): array
    {
        return SpelledTimeIndex::byWords(static function (): array {
            $times = [];
            for ($index = 0; $index < self::HOURS_PER_DAY * self::MINUTES_PER_HOUR; ++$index) {
                $time = new self(intdiv($index, self::MINUTES_PER_HOUR), $index % self::MINUTES_PER_HOUR);
                $times[$time->spell()] = $time;
            }

            return $times;
        });
    }

    /**
     * Like `fromString()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyTime::safeFromString('14:30')->success` is `true`; with '25:00' it is `false`.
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
     * Example: `MalagasyTime::tryFromString('14:30')` returns a `MalagasyTime`; with '25:00' it returns `null`.
     */
    public static function tryFromString(string $text): ?self
    {
        return self::safeFromString($text)->data;
    }

    /**
     * Like `fromParts()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyTime::safeFromParts(14, 30)->success` is `true`; with 24, 0 it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromParts(int $hour, int $minute): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromParts($hour, $minute));
    }

    /**
     * Like `fromParts()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyTime::tryFromParts(14, 30)` returns a `MalagasyTime`; with 24, 0 it returns `null`.
     */
    public static function tryFromParts(int $hour, int $minute): ?self
    {
        return self::safeFromParts($hour, $minute)->data;
    }

    /**
     * Like `fromDateTime()`, but returns the error instead of throwing it.
     *
     * Example: `MalagasyTime::safeFromDateTime(new DateTimeImmutable('14:30'))->success` is `true`; it never fails for a real date.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromDateTime(\DateTimeInterface $time): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromDateTime($time));
    }

    /**
     * Like `fromDateTime()`, but returns `null` instead of throwing.
     *
     * Example: `MalagasyTime::tryFromDateTime(new DateTimeImmutable('14:30'))` returns a `MalagasyTime`; it never fails for a real date.
     */
    public static function tryFromDateTime(\DateTimeInterface $time): ?self
    {
        return self::safeFromDateTime($time)->data;
    }
}
