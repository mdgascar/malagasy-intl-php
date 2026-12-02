<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\DateTime;

use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use PHPUnit\Framework\TestCase;

final class MalagasyDateTimeTest extends TestCase
{
    private const string EXPECTED = "23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro";

    public function testReadsAPhpDateInItsOwnTimeZone(): void
    {
        $date = new \DateTimeImmutable('2026-11-23 14:30:00');

        self::assertSame(self::EXPECTED, MalagasyDateTime::fromDateTime($date)->spell());
    }
}
