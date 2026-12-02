<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\PhoneNumber;

use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneInputTest extends TestCase
{
    private const string TYPED_NATIONAL = '0341234';
    private const string TYPED_INTERNATIONAL = '+261341';
    private const string TYPED_COUNTRY_CODE = '+261';
    private const string TYPED_FOREIGN = '+33 1';
    private const string TYPED_BARE_NATIONAL = '3412';
    private const string FOREIGN_GROUPED = '+331';

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function typedNumbers(): iterable
    {
        yield 'national with trunk zero' => [self::TYPED_NATIONAL, '034 12 34'];
        yield 'international' => [self::TYPED_INTERNATIONAL, '+261 34 1'];
        yield 'country code alone' => [self::TYPED_COUNTRY_CODE, self::TYPED_COUNTRY_CODE];
        yield 'foreign country code' => [self::TYPED_FOREIGN, self::FOREIGN_GROUPED];
        yield 'bare national digits' => [self::TYPED_BARE_NATIONAL, '34 12'];
        yield 'nothing typed' => ['', ''];
    }

    #[DataProvider('typedNumbers')]
    public function testGroupsAPhoneNumberBeingTyped(string $typed, string $expected): void
    {
        self::assertSame($expected, PhoneNumber::formatInput($typed));
    }
}
