<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Ariary;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Tests\Support\Randomness;
use Mdgascar\MalagasyIntl\Tests\Support\ThrownErrorCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaryTest extends TestCase
{
    private const int FUZZ_RUNS = 2000;
    private const int FUZZ_MAX_INPUT_LENGTH = 20;
    private const string FUZZ_ALPHABET = "0123456789 .,-Ar MGAariy\u{a0}\u{202f}€";
    /** Largest integer a float holds exactly (JavaScript's Number.MAX_SAFE_INTEGER). */
    private const int MAX_EXACT_FLOAT_INTEGER = 9_007_199_254_740_991;
    private const string NOT_DIGITS = '/[^0-9]/';
    private const string INVALID_UTF8_AMOUNT = "1\xff500";
    /**
     * Largest supported amount (spec/modules/ariary/data.yaml limits.max).
     * The spec sets no max: amounts stop where an int stops.
     */
    private const int LARGEST_SUPPORTED_AMOUNT = PHP_INT_MAX;
    /** A dot is not a decimal point by default. */
    private const string DOT_DECIMAL_TEXT = '1.5';
    private const int NEGATIVE_AMOUNT = -1500;
    private const string NEGATIVE_FORMATTED = "-1\u{00A0}500\u{00A0}Ar";
    private const float BEYOND_EXACT_FLOAT = -1e16;
    /** Every other run uses a decimal amount. */
    private const int DECIMAL_EVERY = 2;
    /** PHP_INT_MAX + 1 on 64-bit, written as text because no int can hold it. */
    private const string FIRST_AMOUNT_TOO_LARGE = '9 223 372 036 854 775 808';
    private const string LONGER_THAN_ANY_INT = '10 000 000 000 000 000 000';
    private const string LARGEST_AMOUNT_TEXT = 'Ar 9 223 372 036 854 775 807';
    private const string SAMPLE_TEXT = '1 500 Ar';
    private const string ISO_CODE_AMOUNT = "1\u{00A0}500\u{00A0}MGA";
    private const string FRANC_CODE_AMOUNT = "1\u{00A0}500\u{00A0}MGF";
    private const int SAMPLE_AMOUNT = 1500;

    public function testTryParseReturnsTheAmountForValidText(): void
    {
        self::assertSame(self::SAMPLE_AMOUNT, Ariary::tryParse(self::SAMPLE_TEXT)?->amount());
    }

    public function testTryParseReturnsNullInsteadOfThrowing(): void
    {
        self::assertNull(Ariary::tryParse(self::DOT_DECIMAL_TEXT));
    }

    public function testTryParseReturnsNullForNonStrings(): void
    {
        self::assertNull(Ariary::tryParse(self::SAMPLE_AMOUNT));
    }

    public function testSafeParseReturnsTheAmountOnSuccess(): void
    {
        $result = Ariary::safeParse(self::SAMPLE_TEXT);

        self::assertTrue($result->success);
        self::assertSame(self::SAMPLE_AMOUNT, $result->data?->amount());
        self::assertNull($result->error);
    }

    public function testSafeParseReturnsTheErrorCodeInsteadOfThrowing(): void
    {
        $result = Ariary::safeParse(self::DOT_DECIMAL_TEXT);

        self::assertFalse($result->success);
        self::assertNull($result->data);
        self::assertSame(ErrorCode::InvalidFormat, $result->error?->errorCode);
    }

    public function testSafeParseRejectsNonStringsAsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, Ariary::safeParse(self::SAMPLE_AMOUNT)->error?->errorCode);
    }

    public function testRejectsInvalidUtf8AsInvalidFormat(): void
    {
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): Ariary => Ariary::parse(self::INVALID_UTF8_AMOUNT)));
    }

    public function testReadsBackEveryAmountItWritesInEveryLayout(): void
    {
        Randomness::seed();
        for ($run = 0; $run < self::FUZZ_RUNS; ++$run) {
            $amount = $run % self::DECIMAL_EVERY === 0
                ? Ariary::fromInt(mt_rand(0, self::LARGEST_SUPPORTED_AMOUNT))
                : Ariary::fromFloat(mt_rand() / mt_getrandmax() * mt_rand(0, self::MAX_EXACT_FLOAT_INTEGER));
            $grouping = Randomness::pick(Grouping::cases());
            $decimal = Randomness::pick(DecimalSeparator::cases());
            $position = Randomness::pick(SymbolPosition::cases());
            if ($grouping->separator() === $decimal->separator()) {
                continue;
            }
            $text = $amount->format($grouping, $position, $decimal);

            self::assertSame($amount->digits, Ariary::parse($text, $grouping, $decimal)->digits);
        }
    }

    public function testSafeParseAgreesWithTryParseForRandomStrings(): void
    {
        Randomness::seed();
        for ($run = 0; $run < self::FUZZ_RUNS; ++$run) {
            $text = Randomness::text(self::FUZZ_ALPHABET, self::FUZZ_MAX_INPUT_LENGTH);

            self::assertSame(Ariary::tryParse($text) !== null, Ariary::safeParse($text)->success);
        }
    }

    public function testReadsPhpIntMax(): void
    {
        self::assertSame(PHP_INT_MAX, Ariary::parse(self::LARGEST_AMOUNT_TEXT)->amount());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function amountsAbovePhpIntMax(): iterable
    {
        yield 'first amount too large' => [self::FIRST_AMOUNT_TOO_LARGE];
        yield 'longer than any int' => [self::LONGER_THAN_ANY_INT];
    }

    #[DataProvider('amountsAbovePhpIntMax')]
    public function testKeepsAmountsAbovePhpIntMaxExactWithoutRounding(string $text): void
    {
        $amount = Ariary::parse($text);

        self::assertSame(preg_replace(self::NOT_DIGITS, '', $text), $amount->digits);
        self::assertSame(ErrorCode::PrecisionLoss, ThrownErrorCode::from($amount->amount(...)));
    }

    public function testToFmgThrowsPrecisionLossAbovePhpIntMax(): void
    {
        self::assertSame(ErrorCode::PrecisionLoss, ThrownErrorCode::from(Ariary::fromInt(PHP_INT_MAX)->toFmg(...)));
    }

    public function testANegativeAmountIsWrittenAndReadBack(): void
    {
        $amount = Ariary::fromInt(self::NEGATIVE_AMOUNT);

        self::assertSame(self::NEGATIVE_FORMATTED, $amount->format());
        self::assertSame(self::NEGATIVE_AMOUNT, Ariary::parse(self::NEGATIVE_FORMATTED)->amount());
    }

    public function testANegativeAmountHasNoWordsAndNoFrancs(): void
    {
        $amount = Ariary::fromInt(self::NEGATIVE_AMOUNT);

        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from($amount->toFmg(...)));
        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from($amount->spell(...)));
    }

    public function testAnAmountBeyondTheExactRangeIsOutOfRange(): void
    {
        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from(static fn(): Ariary => Ariary::fromFloat(self::BEYOND_EXACT_FLOAT)));
    }

    public function testTheSmallestIntHasNoExactOpposite(): void
    {
        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from(static fn(): Ariary => Ariary::fromInt(PHP_INT_MIN)));
    }

    public function testFormatsAnAmountWithTheIsoCode(): void
    {
        self::assertSame(self::ISO_CODE_AMOUNT, Ariary::fromInt(self::SAMPLE_AMOUNT)->format(currency: CurrencyDisplay::Code));
    }

    public function testFormatsFrancsWithTheIsoCode(): void
    {
        self::assertSame(self::FRANC_CODE_AMOUNT, Ariary::formatFmgCode(self::SAMPLE_AMOUNT));
    }
}
