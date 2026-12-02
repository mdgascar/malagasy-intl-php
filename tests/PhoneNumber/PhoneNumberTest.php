<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\PhoneNumber;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\PhoneNumber\Operator;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;
use Mdgascar\MalagasyIntl\Tests\Support\Randomness;
use Mdgascar\MalagasyIntl\Tests\Support\ThrownErrorCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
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
    private const string FUZZ_ALPHABET = "0123456789 +-.()_ab\u{a0}\u{ff10}";
    private const string INVALID_UTF8_NUMBER = "034\xff12 345 67";
    private const string TRUNK_NUMBER = '+261 (0)34 12 345 67';
    private const string YAS_NATIONAL = '034 12 345 67';
    private const string AIRTEL_NATIONAL = '035 12 345 67';
    private const string UNASSIGNED_NATIONAL = '031 12 345 67';
    private const array OPERATOR_NAMES = ['Orange Madagascar', 'Airtel Madagascar', 'Yas Madagascar', 'Blueline', 'Gulfsat Madagascar'];
    private const string E164 = '+261341234567';

    public function testTryParseReturnsThePhoneNumberForValidInput(): void
    {
        self::assertSame(Operator::Yas, PhoneNumber::tryParse(self::YAS_NATIONAL)?->operator);
        self::assertSame(Operator::Airtel, PhoneNumber::tryParse(self::AIRTEL_NATIONAL)?->operator);
    }

    public function testTryParseReturnsNullInsteadOfThrowing(): void
    {
        self::assertNull(PhoneNumber::tryParse(self::UNASSIGNED_NATIONAL));
    }

    public function testTryParseReturnsNullForNonStrings(): void
    {
        self::assertNull(PhoneNumber::tryParse(self::NUMBER_NOT_A_STRING));
    }

    public function testSafeParseReturnsThePhoneNumberOnSuccess(): void
    {
        $result = PhoneNumber::safeParse(self::YAS_NATIONAL);

        self::assertTrue($result->success);
        self::assertSame(Operator::Yas, $result->data?->operator);
        self::assertNull($result->error);
    }

    public function testSafeParseReturnsTheErrorCodeInsteadOfThrowing(): void
    {
        $result = PhoneNumber::safeParse(self::UNASSIGNED_NATIONAL);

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
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): PhoneNumber => PhoneNumber::parse(self::INVALID_UTF8_NUMBER)));
    }

    public function testIsValidAgreesWithTryParseForRandomStrings(): void
    {
        Randomness::seed();
        for ($run = 0; $run < self::FUZZ_RUNS; ++$run) {
            $input = Randomness::text(self::FUZZ_ALPHABET, self::FUZZ_MAX_INPUT_LENGTH);

            self::assertSame(PhoneNumber::tryParse($input) !== null, PhoneNumber::isValid($input));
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

        self::assertSame(self::OPERATOR_NAMES, $names);
    }

    public function testAWholeNumberIsReadAsItsDigits(): void
    {
        self::assertSame(self::E164, PhoneNumber::parse(self::WHOLE_NUMBER)->e164);
        self::assertTrue(PhoneNumber::isValid(self::WHOLE_NUMBER));
    }

    public function testANegativeNumberIsInvalidType(): void
    {
        self::assertSame(ErrorCode::InvalidType, ThrownErrorCode::from(static fn(): PhoneNumber => PhoneNumber::parse(self::NEGATIVE_NUMBER)));
    }

    public function testATrunkZeroInBracketsAfterTheCountryCodeIsIgnored(): void
    {
        self::assertSame(self::E164, PhoneNumber::parse(self::TRUNK_NUMBER)->e164);
    }
}
