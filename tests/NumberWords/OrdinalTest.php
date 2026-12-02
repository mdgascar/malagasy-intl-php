<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\NumberWords;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use PHPUnit\Framework\TestCase;

final class OrdinalTest extends TestCase
{
    private const int THIRD = 3;
    private const string THIRD_WORD = 'fahatelo';
    private const string CARDINAL_WORD = 'telo';
    private const string NOT_WRITTEN_ORDINAL = 'fahaefatra';

    public function testReadsAnOrdinalBack(): void
    {
        self::assertSame(self::THIRD, NumberWords::parseOrdinal(self::THIRD_WORD)->value());
    }

    public function testTryParseOrdinalReturnsTheNumber(): void
    {
        self::assertSame(self::THIRD, NumberWords::tryParseOrdinal(self::THIRD_WORD)?->value());
    }

    public function testSafeParseOrdinalSucceeds(): void
    {
        self::assertTrue(NumberWords::safeParseOrdinal(self::THIRD_WORD)->success);
    }

    public function testTryParseOrdinalReturnsNullForACardinal(): void
    {
        self::assertNull(NumberWords::tryParseOrdinal(self::CARDINAL_WORD));
    }

    public function testRejectsANumberAsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, NumberWords::safeParseOrdinal(self::THIRD)->error?->errorCode);
    }

    public function testRejectsACardinalAsInvalidFormat(): void
    {
        self::assertSame(ErrorCode::InvalidFormat, NumberWords::safeParseOrdinal(self::CARDINAL_WORD)->error?->errorCode);
    }

    public function testRefusesAnOrdinalThatSpellOrdinalDoesNotWrite(): void
    {
        self::assertNull(NumberWords::tryParseOrdinal(self::NOT_WRITTEN_ORDINAL));
    }
}
