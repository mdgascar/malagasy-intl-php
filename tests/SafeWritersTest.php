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
    private const int THIRD = 3;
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
    private const string BAD_TEXT = 'abc';
    private const string AMOUNT_TEXT = '1500';
    private const int FAR_YEAR = 10000;

    /**
     * @return iterable<string, array{\Closure(): SafeParseResult<mixed>, \Closure(): mixed, \Closure(): SafeParseResult<mixed>, \Closure(): mixed}>
     */
    public static function writers(): iterable
    {
        yield 'spell' => [static fn(): SafeParseResult => NumberWords::safeSpell(self::TWENTY_ONE), static fn(): mixed => NumberWords::trySpell(self::TWENTY_ONE), static fn(): SafeParseResult => NumberWords::safeSpell(-1), static fn(): mixed => NumberWords::trySpell(-1)];
        yield 'spellOrdinal' => [static fn(): SafeParseResult => NumberWords::safeSpellOrdinal(self::THIRD), static fn(): mixed => NumberWords::trySpellOrdinal(self::THIRD), static fn(): SafeParseResult => NumberWords::safeSpellOrdinal(0), static fn(): mixed => NumberWords::trySpellOrdinal(0)];
        yield 'Ariary::fromInt' => [static fn(): SafeParseResult => Ariary::safeFromInt(self::SAMPLE_AMOUNT), static fn(): mixed => Ariary::tryFromInt(self::SAMPLE_AMOUNT), static fn(): SafeParseResult => Ariary::safeFromInt(PHP_INT_MIN), static fn(): mixed => Ariary::tryFromInt(PHP_INT_MIN)];
        yield 'Ariary::fromText' => [static fn(): SafeParseResult => Ariary::safeFromText(self::AMOUNT_TEXT), static fn(): mixed => Ariary::tryFromText(self::AMOUNT_TEXT), static fn(): SafeParseResult => Ariary::safeFromText(self::BAD_TEXT), static fn(): mixed => Ariary::tryFromText(self::BAD_TEXT)];
        yield 'Ariary::fromFloat' => [static fn(): SafeParseResult => Ariary::safeFromFloat(self::SAMPLE_AMOUNT), static fn(): mixed => Ariary::tryFromFloat(self::SAMPLE_AMOUNT), static fn(): SafeParseResult => Ariary::safeFromFloat(INF), static fn(): mixed => Ariary::tryFromFloat(INF)];
        yield 'Ariary::fromFmg' => [static fn(): SafeParseResult => Ariary::safeFromFmg(self::SAMPLE_FRANCS), static fn(): mixed => Ariary::tryFromFmg(self::SAMPLE_FRANCS), static fn(): SafeParseResult => Ariary::safeFromFmg(-1), static fn(): mixed => Ariary::tryFromFmg(-1)];
        yield 'Ariary::formatFmg' => [static fn(): SafeParseResult => Ariary::safeFormatFmg(self::SAMPLE_FRANCS), static fn(): mixed => Ariary::tryFormatFmg(self::SAMPLE_FRANCS), static fn(): SafeParseResult => Ariary::safeFormatFmg(self::BAD_TEXT), static fn(): mixed => Ariary::tryFormatFmg(self::BAD_TEXT)];
        yield 'Ariary::formatFmgCode' => [static fn(): SafeParseResult => Ariary::safeFormatFmgCode(self::SAMPLE_FRANCS), static fn(): mixed => Ariary::tryFormatFmgCode(self::SAMPLE_FRANCS), static fn(): SafeParseResult => Ariary::safeFormatFmgCode(self::BAD_TEXT), static fn(): mixed => Ariary::tryFormatFmgCode(self::BAD_TEXT)];
        yield 'Ariary::spellText' => [static fn(): SafeParseResult => Ariary::safeSpellText(self::AMOUNT_TEXT), static fn(): mixed => Ariary::trySpellText(self::AMOUNT_TEXT), static fn(): SafeParseResult => Ariary::safeSpellText(self::BAD_TEXT), static fn(): mixed => Ariary::trySpellText(self::BAD_TEXT)];
        yield 'MalagasyDate::fromString' => [static fn(): SafeParseResult => MalagasyDate::safeFromString('2026-11-23'), static fn(): mixed => MalagasyDate::tryFromString('2026-11-23'), static fn(): SafeParseResult => MalagasyDate::safeFromString('2026-02-30'), static fn(): mixed => MalagasyDate::tryFromString('2026-02-30')];
        yield 'MalagasyDate::fromParts' => [static fn(): SafeParseResult => MalagasyDate::safeFromParts(self::YEAR, self::MONTH, self::DAY), static fn(): mixed => MalagasyDate::tryFromParts(self::YEAR, self::MONTH, self::DAY), static fn(): SafeParseResult => MalagasyDate::safeFromParts(self::YEAR, self::FEBRUARY, self::MISSING_DAY), static fn(): mixed => MalagasyDate::tryFromParts(self::YEAR, self::FEBRUARY, self::MISSING_DAY)];
        yield 'MalagasyDate::fromDateTime' => [static fn(): SafeParseResult => MalagasyDate::safeFromDateTime(new \DateTimeImmutable('2026-11-23')), static fn(): mixed => MalagasyDate::tryFromDateTime(new \DateTimeImmutable('2026-11-23')), static fn(): SafeParseResult => MalagasyDate::safeFromDateTime((new \DateTimeImmutable())->setDate(self::FAR_YEAR, 1, 1)), static fn(): mixed => MalagasyDate::tryFromDateTime((new \DateTimeImmutable())->setDate(self::FAR_YEAR, 1, 1))];
        yield 'MalagasyDate::monthName' => [static fn(): SafeParseResult => MalagasyDate::safeMonthName(self::MONTH), static fn(): mixed => MalagasyDate::tryMonthName(self::MONTH), static fn(): SafeParseResult => MalagasyDate::safeMonthName(self::NO_SUCH_MONTH), static fn(): mixed => MalagasyDate::tryMonthName(self::NO_SUCH_MONTH)];
        yield 'MalagasyDate::weekdayName' => [static fn(): SafeParseResult => MalagasyDate::safeWeekdayName(self::MONDAY), static fn(): mixed => MalagasyDate::tryWeekdayName(self::MONDAY), static fn(): SafeParseResult => MalagasyDate::safeWeekdayName(self::NO_SUCH_WEEKDAY), static fn(): mixed => MalagasyDate::tryWeekdayName(self::NO_SUCH_WEEKDAY)];
        yield 'MalagasyTime::fromString' => [static fn(): SafeParseResult => MalagasyTime::safeFromString('14:30'), static fn(): mixed => MalagasyTime::tryFromString('14:30'), static fn(): SafeParseResult => MalagasyTime::safeFromString('25:00'), static fn(): mixed => MalagasyTime::tryFromString('25:00')];
        yield 'MalagasyTime::fromParts' => [static fn(): SafeParseResult => MalagasyTime::safeFromParts(self::HOUR, self::MINUTE), static fn(): mixed => MalagasyTime::tryFromParts(self::HOUR, self::MINUTE), static fn(): SafeParseResult => MalagasyTime::safeFromParts(self::NO_SUCH_HOUR, 0), static fn(): mixed => MalagasyTime::tryFromParts(self::NO_SUCH_HOUR, 0)];
        yield 'MalagasyDateTime::fromString' => [static fn(): SafeParseResult => MalagasyDateTime::safeFromString('2026-11-23T14:30'), static fn(): mixed => MalagasyDateTime::tryFromString('2026-11-23T14:30'), static fn(): SafeParseResult => MalagasyDateTime::safeFromString('2026-11-23'), static fn(): mixed => MalagasyDateTime::tryFromString('2026-11-23')];
        yield 'MalagasyDateTime::fromDateTime' => [static fn(): SafeParseResult => MalagasyDateTime::safeFromDateTime(new \DateTimeImmutable('2026-11-23 14:30')), static fn(): mixed => MalagasyDateTime::tryFromDateTime(new \DateTimeImmutable('2026-11-23 14:30')), static fn(): SafeParseResult => MalagasyDateTime::safeFromDateTime((new \DateTimeImmutable())->setDate(self::FAR_YEAR, 1, 1)), static fn(): mixed => MalagasyDateTime::tryFromDateTime((new \DateTimeImmutable())->setDate(self::FAR_YEAR, 1, 1))];
    }

    /**
     * @param \Closure(): SafeParseResult<mixed> $safeGood
     * @param \Closure(): mixed $tryGood
     * @param \Closure(): SafeParseResult<mixed> $safeBad
     * @param \Closure(): mixed $tryBad
     */
    #[DataProvider('writers')]
    public function testSafeAndTryFormsNeverThrow(\Closure $safeGood, \Closure $tryGood, \Closure $safeBad, \Closure $tryBad): void
    {
        self::assertTrue($safeGood()->success);
        self::assertNotNull($tryGood());
        self::assertFalse($safeBad()->success);
        self::assertNull($tryBad());
    }

    public function testMalagasyTimeFromADateNeverFails(): void
    {
        $date = new \DateTimeImmutable('2026-11-23 14:30');

        self::assertTrue(MalagasyTime::safeFromDateTime($date)->success);
        self::assertNotNull(MalagasyTime::tryFromDateTime($date));
    }
}
