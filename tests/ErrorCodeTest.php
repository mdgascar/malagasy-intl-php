<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MessageLocale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ErrorCodeTest extends TestCase
{
    private const string FRENCH_INVALID_FORMAT = "Cette valeur n'est pas écrite dans un format lisible.";
    private const string ENGLISH_INVALID_TYPE = 'This value has the wrong type.';

    /**
     * @return iterable<string, array{ErrorCode, MessageLocale}>
     */
    public static function codesInEveryLocale(): iterable
    {
        foreach (ErrorCode::cases() as $code) {
            foreach (MessageLocale::cases() as $locale) {
                yield $code->value . ' in ' . $locale->value => [$code, $locale];
            }
        }
    }

    #[DataProvider('codesInEveryLocale')]
    public function testDescribesEveryErrorCodeInBothLanguages(ErrorCode $code, MessageLocale $locale): void
    {
        self::assertNotSame('', $code->describe($locale));
    }

    public function testDescribesAnErrorInFrench(): void
    {
        self::assertSame(self::FRENCH_INVALID_FORMAT, ErrorCode::InvalidFormat->describe(MessageLocale::French));
    }

    public function testDescribesAnErrorInEnglishByDefault(): void
    {
        self::assertSame(self::ENGLISH_INVALID_TYPE, ErrorCode::InvalidType->describe());
    }
}
