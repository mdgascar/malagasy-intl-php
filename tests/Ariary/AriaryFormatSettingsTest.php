<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Ariary;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaryFormatSettingsTest extends TestCase
{
    private const string TYPED_AMOUNT = '1500.5';
    private const string TYPED_GROUPED = '1,500.5';
    private const int AMOUNT = 1500;
    private const float DECIMAL_AMOUNT = 1500.5;
    private const string ENGLISH_STYLE_TEXT = '1,500.5';
    private const string SPACED_TEXT = '1 500';
    private const string PLAIN_DECIMAL_TEXT = '1500,5';
    private const string DOT_DECIMAL_TEXT = '1 500.5';
    private const string FORMATTED_DEFAULT = "1\u{00A0}500\u{00A0}Ar";
    private const string FORMATTED_ENGLISH_CODE = "MGA\u{00A0}1,500.5";

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function readableAmounts(): iterable
    {
        yield 'an Ariary' => [Ariary::fromInt(self::AMOUNT)];
        yield 'an int' => [self::AMOUNT];
        yield 'a float' => [(float) self::AMOUNT];
        yield 'Malagasy text with spaces' => ['Ar 1 500'];
        yield 'Malagasy text with a dot' => ['1.500 Ar'];
    }

    #[DataProvider('readableAmounts')]
    public function testParseAcceptsAnAmountInEveryFormAnAppHasIt(mixed $value): void
    {
        self::assertEquals(self::AMOUNT, (new AriaryFormatSettings())->parse($value)->amount());
    }

    public function testFormatsWithTheMalagasyDefaults(): void
    {
        self::assertSame(self::FORMATTED_DEFAULT, (new AriaryFormatSettings())->format(Ariary::fromInt(self::AMOUNT)));
    }

    public function testFormatsWithTheChosenConvention(): void
    {
        $settings = new AriaryFormatSettings(Grouping::Comma, SymbolPosition::Before, DecimalSeparator::Dot, CurrencyDisplay::Code);

        self::assertSame(self::FORMATTED_ENGLISH_CODE, $settings->format(Ariary::fromFloat(self::DECIMAL_AMOUNT)));
    }

    public function testParseUsesTheChosenDecimalSeparator(): void
    {
        $settings = new AriaryFormatSettings(decimal: DecimalSeparator::Dot);

        self::assertSame(self::DECIMAL_AMOUNT, $settings->parse(self::DOT_DECIMAL_TEXT)->amount());
    }

    public function testEnglishStyleReadsEnglishStyleText(): void
    {
        $settings = new AriaryFormatSettings(Grouping::Comma, decimal: DecimalSeparator::Dot);

        self::assertSame(self::DECIMAL_AMOUNT, $settings->parse(self::ENGLISH_STYLE_TEXT)->amount());
        self::assertNull($settings->tryParse(self::SPACED_TEXT));
    }

    public function testNoGroupingReadsOnlyPlainNumbers(): void
    {
        $settings = new AriaryFormatSettings(Grouping::None);

        self::assertSame(self::DECIMAL_AMOUNT, $settings->parse(self::PLAIN_DECIMAL_TEXT)->amount());
        self::assertNull($settings->tryParse(self::SPACED_TEXT));
    }

    public function testParseRejectsOtherTypesWithInvalidType(): void
    {
        $this->expectExceptionObject(new MalagasyIntlException(ErrorCode::InvalidType, 'An Ariary amount must be an Ariary, int, float or string, got array.'));

        (new AriaryFormatSettings())->parse([self::AMOUNT]);
    }

    public function testTryParseReturnsNullForInvalidInput(): void
    {
        $settings = new AriaryFormatSettings();

        self::assertNull($settings->tryParse(INF));
        self::assertNull($settings->tryParse('abc'));
        self::assertNull($settings->tryParse(null));
    }

    public function testRefusesTheSameCharacterForGroupingAndDecimal(): void
    {
        $this->expectException(MalagasyIntlException::class);

        new AriaryFormatSettings(Grouping::Comma, SymbolPosition::After, DecimalSeparator::Comma);
    }

    public function testInputIsGroupedWithTheConfiguredSeparators(): void
    {
        $settings = new AriaryFormatSettings(Grouping::Comma, SymbolPosition::After, DecimalSeparator::Dot);

        self::assertSame(self::TYPED_GROUPED, $settings->formatInput(self::TYPED_AMOUNT));
    }
}
