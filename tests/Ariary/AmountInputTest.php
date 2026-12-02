<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Ariary;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AmountInputTest extends TestCase
{
    private const string TYPED_THOUSANDS = '1500';
    private const string DOT_GROUPED = '1.500';

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function typedAmounts(): iterable
    {
        yield 'currency dropped, decimal mark kept' => ['Ar 1500,', "1\u{00A0}500,"];
        yield 'no whole part' => [',5', '0,5'];
        yield 'nothing typed' => ['', ''];
    }

    #[DataProvider('typedAmounts')]
    public function testGroupsAnAmountBeingTyped(string $typed, string $expected): void
    {
        self::assertSame($expected, Ariary::formatInput($typed));
    }

    public function testGroupsWithTheChosenSeparator(): void
    {
        self::assertSame(self::DOT_GROUPED, Ariary::formatInput(self::TYPED_THOUSANDS, Grouping::Dot));
    }
}
