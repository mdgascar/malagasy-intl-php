<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Ariary;

use Mdgascar\MalagasyIntl\Ariary\AllowedSign;
use Mdgascar\MalagasyIntl\Ariary\Ariary;
use PHPUnit\Framework\TestCase;

final class AllowedSignTest extends TestCase
{
    private const string POSITIVE = '1500';
    private const string NEGATIVE = '-1500';

    public function testNotNegativeAcceptsFromZeroUp(): void
    {
        self::assertTrue(AllowedSign::NotNegative->accepts(Ariary::fromText(self::POSITIVE)));
        self::assertFalse(AllowedSign::NotNegative->accepts(Ariary::fromText(self::NEGATIVE)));
    }

    public function testAnyAcceptsNegativesToo(): void
    {
        self::assertTrue(AllowedSign::Any->accepts(Ariary::fromText(self::NEGATIVE)));
    }

    public function testNothingReadIsNeverAccepted(): void
    {
        self::assertFalse(AllowedSign::Any->accepts(null));
        self::assertFalse(AllowedSign::NotNegative->accepts(null));
    }
}
