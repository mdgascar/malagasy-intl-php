<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\DateTime;

use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\ErrorCode;
use PHPUnit\Framework\TestCase;

final class MalagasyDateTimeTest extends TestCase
{
    private const int AFTERNOON_HOUR = 14;
    private const int NOT_A_STRING = 3;
    private const string DATE_AND_TIME = "23 Novambra 2026 amin'ny roa ora tolakandro";
    private const string DATE_ALONE = '23 Novambra 2026';
    private const string DATE_WITH_FULL_STYLE = "Alatsinainy 23 Novambra 2026 amin'ny roa ora tolakandro";
    private const string EXPECTED = "23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro";

    public function testReadsAPhpDateInItsOwnTimeZone(): void
    {
        $date = new \DateTimeImmutable('2026-11-23 14:30:00');

        self::assertSame(self::EXPECTED, MalagasyDateTime::fromDateTime($date)->spell());
    }

    public function testParseReadsADateAndATimeBack(): void
    {
        self::assertSame(self::AFTERNOON_HOUR, MalagasyDateTime::parse(self::DATE_AND_TIME)->time->hour);
    }

    public function testTryParseReadsTheFullDateStyle(): void
    {
        self::assertSame(self::AFTERNOON_HOUR, MalagasyDateTime::tryParse(self::DATE_WITH_FULL_STYLE)?->time->hour);
    }

    public function testSafeParseReadsOnlyTheGivenStyle(): void
    {
        self::assertTrue(MalagasyDateTime::safeParse(self::DATE_AND_TIME, DateStyle::DEFAULT)->success);
    }

    public function testTryParseRefusesADateWithoutATime(): void
    {
        self::assertNull(MalagasyDateTime::tryParse(self::DATE_ALONE));
    }

    public function testSafeParseRejectsANonStringAsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, MalagasyDateTime::safeParse(self::NOT_A_STRING)->error?->errorCode);
    }
}
