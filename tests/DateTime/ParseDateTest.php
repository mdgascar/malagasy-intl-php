<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\DateTime;

use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Tests\Support\Randomness;
use PHPUnit\Framework\TestCase;

final class ParseDateTest extends TestCase
{
    private const int FUZZ_RUNS = 500;
    /** From year 32 no year can pass for a day, so no two styles read one text differently. */
    private const int FIRST_YEAR_NO_STYLE_COLLIDES = 32;
    private const int MAX_YEAR = 9999;
    private const int MONTHS = 12;
    private const int DAYS_IN_SHORTEST_MONTH = 28;
    private const int SAMPLE_DAY = 23;
    private const string NUMERIC_DATE = '23/11/2026';
    private const string MISSING_DAY_DATE = '30/02/2026';
    private const string NAMED_DATE = '23 Novambra 2026';

    public function testReadsBackEveryDateFormatWritesInEveryStyle(): void
    {
        Randomness::seed();
        for ($run = 0; $run < self::FUZZ_RUNS; ++$run) {
            $date = MalagasyDate::fromParts(
                mt_rand(self::FIRST_YEAR_NO_STYLE_COLLIDES, self::MAX_YEAR),
                mt_rand(1, self::MONTHS),
                mt_rand(1, self::DAYS_IN_SHORTEST_MONTH),
            );
            foreach (DateStyle::cases() as $style) {
                self::assertEquals($date, MalagasyDate::parse($date->format($style)));
            }
        }
    }

    public function testSafeParseReadsANumericDate(): void
    {
        self::assertSame(self::SAMPLE_DAY, MalagasyDate::safeParse(self::NUMERIC_DATE)->data?->day);
    }

    public function testSafeParseRejectsANonStringAsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, MalagasyDate::safeParse(self::SAMPLE_DAY)->error?->errorCode);
    }

    public function testSafeParseRejectsADayThatDoesNotExist(): void
    {
        self::assertSame(ErrorCode::InvalidFormat, MalagasyDate::safeParse(self::MISSING_DAY_DATE)->error?->errorCode);
    }

    public function testTryParseReturnsNullForADayThatDoesNotExist(): void
    {
        self::assertNull(MalagasyDate::tryParse(self::MISSING_DAY_DATE));
    }

    public function testTryParseReadsADateWithAMonthName(): void
    {
        self::assertSame(self::SAMPLE_DAY, MalagasyDate::tryParse(self::NAMED_DATE)?->day);
    }
}
