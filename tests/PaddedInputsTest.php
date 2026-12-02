<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaddedInputsTest extends TestCase
{
    private const string PADDED_DATE = ' 2025-11-24 ';
    private const string PADDED_TIME = ' 14:30 ';
    private const string PADDED_DATE_TIME = ' 2026-11-23T14:30 ';
    private const string PADDED_AMOUNT = ' 1500 ';
    private const string PADDED_DIGIT = ' 3 ';
    private const int NOVEMBER_DAY = 24;
    private const int AFTERNOON_HOUR = 14;
    private const string AMOUNT_DIGITS = '1500';

    /**
     * @return iterable<string, array{\Closure(): mixed, mixed}>
     */
    public static function paddedInputs(): iterable
    {
        yield 'date' => [static fn(): int => MalagasyDate::fromString(self::PADDED_DATE)->day, self::NOVEMBER_DAY];
        yield 'time' => [static fn(): int => MalagasyTime::fromString(self::PADDED_TIME)->hour, self::AFTERNOON_HOUR];
        yield 'date and time' => [static fn(): int => MalagasyDateTime::fromString(self::PADDED_DATE_TIME)->time->hour, self::AFTERNOON_HOUR];
        yield 'number to spell' => [static fn(): string => NumberWords::spell(self::PADDED_AMOUNT), 'dimanjato sy arivo'];
        yield 'ordinal to spell' => [static fn(): string => NumberWords::spellOrdinal(self::PADDED_DIGIT), 'fahatelo'];
        yield 'amount text' => [static fn(): string => Ariary::fromText(self::PADDED_AMOUNT)->digits, self::AMOUNT_DIGITS];
    }

    /**
     * @param \Closure(): mixed $read
     */
    #[DataProvider('paddedInputs')]
    public function testIgnoresSpacesAroundTextInputs(\Closure $read, mixed $expected): void
    {
        self::assertSame($expected, $read());
    }
}
