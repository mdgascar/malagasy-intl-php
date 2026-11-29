<?php

declare(strict_types=1);

namespace Mdgascar\MdgUtils\Tests\Date;

use Mdgascar\MdgUtils\Date\MalagasyDateTime;
use PHPUnit\Framework\TestCase;

final class MalagasyDateTimeTest extends TestCase
{
    private const string EXPECTED = "23 Novambra 2026 amin'ny roa sy sasany tolakandro";

    public function testReadsAPhpDateInItsOwnTimeZone(): void
    {
        $date = new \DateTimeImmutable('2026-11-23 14:30:00');

        self::assertSame(self::EXPECTED, MalagasyDateTime::fromDateTime($date)->spell());
    }
}
