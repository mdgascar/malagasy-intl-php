<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\NumberWords;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\Tests\Support\Randomness;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParseWordsTest extends TestCase
{
    private const int FUZZ_RUNS = 300;
    /** Spec rule 15: parse() reads up to 15 digits. */
    private const int LARGEST_READ = 999_999_999_999_999;
    private const string TOO_LARGE_WORDS = 'iray tapitrisa lavitrisa';
    private const int TWO_THOUSAND = 2000;
    private const string TWO_THOUSAND_WORDS = 'roa arivo';
    private const string NOT_A_NUMBER = 'roa sy';
    private const string TWO_THOUSAND_DIGITS = '2000';
    /** Past the 4096-character limit. */
    private const int TOO_LONG_REPEATS = 1100;

    public function testReadsBackEveryNumberSpellWritesInBothSystems(): void
    {
        Randomness::seed();
        for ($run = 0; $run < self::FUZZ_RUNS; ++$run) {
            $number = mt_rand(0, self::LARGEST_READ);
            foreach (NumberSystem::cases() as $system) {
                self::assertSame($number, NumberWords::parse(NumberWords::spell($number, $system))->value());
            }
        }
    }

    public function testThrowsOutOfRangeAboveFifteenDigits(): void
    {
        self::assertSame(ErrorCode::OutOfRange, NumberWords::safeParse(self::TOO_LARGE_WORDS)->error?->errorCode);
    }

    public function testSafeParseReadsWords(): void
    {
        self::assertSame(self::TWO_THOUSAND, NumberWords::safeParse(self::TWO_THOUSAND_WORDS)->data?->value());
    }

    public function testSafeParseRejectsANonStringAsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, NumberWords::safeParse(self::TWO_THOUSAND)->error?->errorCode);
    }

    public function testSafeParseRejectsWordsThatAreNotNumbers(): void
    {
        self::assertSame(ErrorCode::InvalidFormat, NumberWords::safeParse(self::NOT_A_NUMBER)->error?->errorCode);
    }

    public function testTryParseReturnsNullForWordsThatAreNotNumbers(): void
    {
        self::assertNull(NumberWords::tryParse(self::NOT_A_NUMBER));
    }

    public function testTryParseKeepsTheExactDigits(): void
    {
        self::assertSame(self::TWO_THOUSAND_DIGITS, NumberWords::tryParse(self::TWO_THOUSAND_WORDS)?->digits);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wordsSpellNeverWrites(): iterable
    {
        yield 'two decimal words' => ['iray faingo roa faingo telo'];
        yield 'only zeros after faingo' => ['iray faingo aotra'];
        yield 'a smaller part larger than its group' => ['dimy alina amby roa arivo lavitrisa'];
        yield 'a traditional name inside a count' => ['roa safatsiroa lavitrisa'];
        yield 'longer than the limit' => [str_repeat('roa ', self::TOO_LONG_REPEATS)];
    }

    #[DataProvider('wordsSpellNeverWrites')]
    public function testRejectsWordsSpellNeverWrites(string $words): void
    {
        self::assertSame(ErrorCode::InvalidFormat, NumberWords::safeParse($words)->error?->errorCode);
    }
}
