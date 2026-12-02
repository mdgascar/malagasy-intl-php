<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\DateTime;

use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Tests\Support\ThrownErrorCode;
use PHPUnit\Framework\TestCase;

final class UnixMillisecondsTest extends TestCase
{
    private const int NOVEMBER_24_2025_19H = 1764000000000;
    private const int TOO_EARLY_MILLISECONDS = 999999999999;
    private const int NOVEMBER_24 = 24;
    private const int HOUR_IN_MADAGASCAR = 19;

    public function testReadsTheDateInMadagascarTime(): void
    {
        self::assertSame(self::NOVEMBER_24, MalagasyDate::fromMilliseconds(self::NOVEMBER_24_2025_19H)->day);
    }

    public function testReadsTheTimeInMadagascarTime(): void
    {
        self::assertSame(self::HOUR_IN_MADAGASCAR, MalagasyTime::fromMilliseconds(self::NOVEMBER_24_2025_19H)->hour);
    }

    public function testReadsTheDateAndTimeInMadagascarTime(): void
    {
        self::assertSame(self::HOUR_IN_MADAGASCAR, MalagasyDateTime::fromMilliseconds(self::NOVEMBER_24_2025_19H)->time->hour);
    }

    public function testRefusesMillisecondsOutsideTheWindow(): void
    {
        self::assertSame(ErrorCode::InvalidType, ThrownErrorCode::from(static fn(): MalagasyDate => MalagasyDate::fromMilliseconds(self::TOO_EARLY_MILLISECONDS)));
    }
}
