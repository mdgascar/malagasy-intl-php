<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\PhoneNumber;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\PhoneNumber\Operator;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    private const int RANDOM_SEED = 2026;
    private const int FUZZ_RUNS = 2000;
    /**
     * Longer than most phone spellings, short enough to stay under the 32-character limit often.
     */
    private const int FUZZ_MAX_INPUT_LENGTH = 20;
    private const string YAS_NUMBER_WITH_NEW_PREFIX = '0381234567';
    /** A phone number given as an integer instead of a string. */
    private const float NUMBER_NOT_A_STRING = 3412345.5;
    private const int WHOLE_NUMBER = 341234567;
    private const int NEGATIVE_NUMBER = -341234567;
    private const string TRUNK_NUMBER = '+261 (0)34 12 345 67';
    private const string E164 = '+261341234567';

    public function testTryParseReturnsThePhoneNumberForValidInput(): void
    {
        self::assertSame(Operator::Yas, PhoneNumber::tryParse('034 12 345 67')?->operator);
        self::assertSame(Operator::Airtel, PhoneNumber::tryParse('035 12 345 67')?->operator);
    }

    public function testTryParseReturnsNullInsteadOfThrowing(): void
    {
        self::assertNull(PhoneNumber::tryParse('031 12 345 67'));
    }

    public function testTryParseReturnsNullForNonStrings(): void
    {
        self::assertNull(PhoneNumber::tryParse(self::NUMBER_NOT_A_STRING));
    }

    public function testSafeParseReturnsThePhoneNumberOnSuccess(): void
    {
        $result = PhoneNumber::safeParse('034 12 345 67');

        self::assertTrue($result->success);
        self::assertSame(Operator::Yas, $result->data?->operator);
        self::assertNull($result->error);
    }

    public function testSafeParseReturnsTheErrorCodeInsteadOfThrowing(): void
    {
        $result = PhoneNumber::safeParse('031 12 345 67');

        self::assertFalse($result->success);
        self::assertNull($result->data);
        self::assertSame(ErrorCode::UnknownOperator, $result->error?->errorCode);
    }

    public function testSafeParseRejectsNonStringsAsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, PhoneNumber::safeParse(self::NUMBER_NOT_A_STRING)->error?->errorCode);
    }

    public function testRejectsInvalidUtf8AsInvalidFormat(): void
    {
        $this->expectExceptionObject(new MalagasyIntlException(ErrorCode::InvalidFormat, 'Phone numbers must be valid UTF-8 text.'));

        PhoneNumber::parse("034\xff12 345 67");
    }

    public function testNeverThrowsAnythingButMalagasyIntlExceptionForRandomStrings(): void
    {
        mt_srand(self::RANDOM_SEED);
        $alphabet = "0123456789 +-.()_ab\u{a0}\u{ff10}";
        $characters = preg_split('//u', $alphabet, -1, \PREG_SPLIT_NO_EMPTY);
        self::assertIsArray($characters);
        for ($run = 0; $run < self::FUZZ_RUNS; ++$run) {
            $input = '';
            for ($index = mt_rand(0, self::FUZZ_MAX_INPUT_LENGTH); $index > 0; --$index) {
                $input .= $characters[mt_rand(0, \count($characters) - 1)];
            }
            $phone = PhoneNumber::tryParse($input);

            self::assertSame($phone !== null, PhoneNumber::isValid($input));
        }
    }

    /**
     * @return iterable<string, array{PhoneNumberFormat}>
     */
    public static function formats(): iterable
    {
        foreach (PhoneNumberFormat::cases() as $format) {
            yield $format->value => [$format];
        }
    }

    #[DataProvider('formats')]
    public function testReadsBackEveryFormatItWrites(PhoneNumberFormat $format): void
    {
        $phone = PhoneNumber::parse(self::YAS_NUMBER_WITH_NEW_PREFIX);

        self::assertEquals($phone, PhoneNumber::parse($phone->format($format)));
    }

    public function testNamesEveryOperator(): void
    {
        $names = array_map(static fn(Operator $operator): string => $operator->displayName(), Operator::cases());

        self::assertSame(['Orange Madagascar', 'Airtel Madagascar', 'Yas Madagascar', 'Blueline', 'Gulfsat Madagascar'], $names);
    }

    public function testAWholeNumberIsReadAsItsDigits(): void
    {
        self::assertSame(self::E164, PhoneNumber::parse(self::WHOLE_NUMBER)->e164);
        self::assertTrue(PhoneNumber::isValid(self::WHOLE_NUMBER));
    }

    public function testANegativeNumberIsInvalidType(): void
    {
        $this->expectExceptionObject(new MalagasyIntlException(ErrorCode::InvalidType, 'Expected the phone number as a string, or a whole number of digits.'));
        PhoneNumber::parse(self::NEGATIVE_NUMBER);
    }

    public function testATrunkZeroInBracketsAfterTheCountryCodeIsIgnored(): void
    {
        self::assertSame(self::E164, PhoneNumber::parse(self::TRUNK_NUMBER)->e164);
    }
}
