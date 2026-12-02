<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\SafeParseResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SafeWritersTest extends TestCase
{
    private const int SAMPLE_AMOUNT = 1500;
    private const int SAMPLE_FRANCS = 7500;
    private const int TWENTY_ONE = 21;
    private const int NEGATIVE = -1;
    private const int THIRD = 3;
    private const int ZERO = 0;
    private const int YEAR = 2026;
    private const int MONTH = 11;
    private const int DAY = 23;
    private const int MISSING_DAY = 30;
    private const int FEBRUARY = 2;
    private const int HOUR = 14;
    private const int MINUTE = 30;
    private const int NO_SUCH_HOUR = 24;
    private const int NO_SUCH_MONTH = 13;
    private const int NO_SUCH_WEEKDAY = 8;
    private const int MONDAY = 1;
    private const int FAR_YEAR = 10000;
    private const string BAD_TEXT = 'abc';
    private const string AMOUNT_TEXT = '1500';
    private const string DATE_TEXT = '2026-11-23';
    private const string MISSING_DATE_TEXT = '2026-02-30';
    private const string TIME_TEXT = '14:30';
    private const string NO_SUCH_TIME_TEXT = '25:00';
    private const string DATE_TIME_TEXT = '2026-11-23T14:30';
    private const string PHP_DATE_TIME = '2026-11-23 14:30';

    /**
     * Each writer as its `safe` form, its `try` form, arguments it accepts and arguments it rejects.
     *
     * @return iterable<string, array{callable, callable, list<mixed>, list<mixed>}>
     */
    public static function writers(): iterable
    {
        $tooFar = (new \DateTimeImmutable())->setDate(self::FAR_YEAR, 1, 1);

        yield 'spell' => [NumberWords::safeSpell(...), NumberWords::trySpell(...), [self::TWENTY_ONE], [self::NEGATIVE]];
        yield 'spellOrdinal' => [NumberWords::safeSpellOrdinal(...), NumberWords::trySpellOrdinal(...), [self::THIRD], [self::ZERO]];
        yield 'Ariary::fromInt' => [Ariary::safeFromInt(...), Ariary::tryFromInt(...), [self::SAMPLE_AMOUNT], [PHP_INT_MIN]];
        yield 'Ariary::fromText' => [Ariary::safeFromText(...), Ariary::tryFromText(...), [self::AMOUNT_TEXT], [self::BAD_TEXT]];
        yield 'Ariary::fromFloat' => [Ariary::safeFromFloat(...), Ariary::tryFromFloat(...), [(float) self::SAMPLE_AMOUNT], [INF]];
        yield 'Ariary::fromFmg' => [Ariary::safeFromFmg(...), Ariary::tryFromFmg(...), [self::SAMPLE_FRANCS], [self::NEGATIVE]];
        yield 'Ariary::formatFmg' => [Ariary::safeFormatFmg(...), Ariary::tryFormatFmg(...), [self::SAMPLE_FRANCS], [self::BAD_TEXT]];
        yield 'Ariary::formatFmgCode' => [Ariary::safeFormatFmgCode(...), Ariary::tryFormatFmgCode(...), [self::SAMPLE_FRANCS], [self::BAD_TEXT]];
        yield 'Ariary::spellText' => [Ariary::safeSpellText(...), Ariary::trySpellText(...), [self::AMOUNT_TEXT], [self::BAD_TEXT]];
        yield 'MalagasyDate::fromString' => [MalagasyDate::safeFromString(...), MalagasyDate::tryFromString(...), [self::DATE_TEXT], [self::MISSING_DATE_TEXT]];
        yield 'MalagasyDate::fromParts' => [MalagasyDate::safeFromParts(...), MalagasyDate::tryFromParts(...), [self::YEAR, self::MONTH, self::DAY], [self::YEAR, self::FEBRUARY, self::MISSING_DAY]];
        yield 'MalagasyDate::fromDateTime' => [MalagasyDate::safeFromDateTime(...), MalagasyDate::tryFromDateTime(...), [new \DateTimeImmutable(self::DATE_TEXT)], [$tooFar]];
        yield 'MalagasyDate::monthName' => [MalagasyDate::safeMonthName(...), MalagasyDate::tryMonthName(...), [self::MONTH], [self::NO_SUCH_MONTH]];
        yield 'MalagasyDate::weekdayName' => [MalagasyDate::safeWeekdayName(...), MalagasyDate::tryWeekdayName(...), [self::MONDAY], [self::NO_SUCH_WEEKDAY]];
        yield 'MalagasyTime::fromString' => [MalagasyTime::safeFromString(...), MalagasyTime::tryFromString(...), [self::TIME_TEXT], [self::NO_SUCH_TIME_TEXT]];
        yield 'MalagasyTime::fromParts' => [MalagasyTime::safeFromParts(...), MalagasyTime::tryFromParts(...), [self::HOUR, self::MINUTE], [self::NO_SUCH_HOUR, self::ZERO]];
        yield 'MalagasyDateTime::fromString' => [MalagasyDateTime::safeFromString(...), MalagasyDateTime::tryFromString(...), [self::DATE_TIME_TEXT], [self::DATE_TEXT]];
        yield 'MalagasyDateTime::fromDateTime' => [MalagasyDateTime::safeFromDateTime(...), MalagasyDateTime::tryFromDateTime(...), [new \DateTimeImmutable(self::PHP_DATE_TIME)], [$tooFar]];
    }

    /**
     * @param callable(mixed ...): SafeParseResult<mixed> $safe
     * @param callable(mixed ...): mixed                  $try
     * @param list<mixed>                                 $accepted
     * @param list<mixed>                                 $rejected
     */
    #[DataProvider('writers')]
    public function testSafeFormReturnsTheValueOfAnAcceptedInput(callable $safe, callable $try, array $accepted, array $rejected): void
    {
        self::assertTrue($safe(...$accepted)->success);
    }

    /**
     * @param callable(mixed ...): SafeParseResult<mixed> $safe
     * @param callable(mixed ...): mixed                  $try
     * @param list<mixed>                                 $accepted
     * @param list<mixed>                                 $rejected
     */
    #[DataProvider('writers')]
    public function testSafeFormReturnsTheErrorOfARejectedInput(callable $safe, callable $try, array $accepted, array $rejected): void
    {
        $result = $safe(...$rejected);

        self::assertFalse($result->success);
        self::assertNotNull($result->error);
    }

    /**
     * @param callable(mixed ...): SafeParseResult<mixed> $safe
     * @param callable(mixed ...): mixed                  $try
     * @param list<mixed>                                 $accepted
     * @param list<mixed>                                 $rejected
     */
    #[DataProvider('writers')]
    public function testTryFormReturnsTheValueOfAnAcceptedInput(callable $safe, callable $try, array $accepted, array $rejected): void
    {
        self::assertNotNull($try(...$accepted));
    }

    /**
     * @param callable(mixed ...): SafeParseResult<mixed> $safe
     * @param callable(mixed ...): mixed                  $try
     * @param list<mixed>                                 $accepted
     * @param list<mixed>                                 $rejected
     */
    #[DataProvider('writers')]
    public function testTryFormReturnsNullForARejectedInput(callable $safe, callable $try, array $accepted, array $rejected): void
    {
        self::assertNull($try(...$rejected));
    }

    public function testMalagasyTimeFromADateNeverFails(): void
    {
        $date = new \DateTimeImmutable(self::PHP_DATE_TIME);

        self::assertTrue(MalagasyTime::safeFromDateTime($date)->success);
        self::assertNotNull(MalagasyTime::tryFromDateTime($date));
    }
}
