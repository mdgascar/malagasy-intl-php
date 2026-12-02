<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\MessageLocale;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use PHPUnit\Framework\TestCase;

final class NewInputsTest extends TestCase
{
    private const int NOVEMBER_24_2025_19H = 1764000000000;
    private const int TOO_EARLY_MILLISECONDS = 999999999999;
    private const int NOVEMBER_24 = 24;
    private const int HOUR_IN_MADAGASCAR = 19;
    private const int AFTERNOON_HOUR = 14;
    private const int THIRD = 3;
    private const string PADDED_AMOUNT = ' 1500 ';
    private const string PADDED_DIGIT = ' 3 ';
    private const string AMOUNT_DIGITS = '1500';
    private const string AMOUNT_WITH_DOT = '1.500';
    private const string NATIONAL_TYPED = '0341234';
    private const string INTERNATIONAL_TYPED = '+261341';
    private const string COUNTRY_CODE_TYPED = '+261';
    private const string FOREIGN_TYPED = '+331';
    private const string BARE_NATIONAL_TYPED = '3412';
    private const string THIRD_WORD = 'fahatelo';
    private const string CARDINAL_WORD = 'telo';
    private const string NOT_WRITTEN_ORDINAL = 'fahaefatra';
    private const string DATE_AND_TIME = "23 Novambra 2026 amin'ny roa ora tolakandro";
    private const string DATE_ALONE = '23 Novambra 2026';
    private const string DATE_WITH_FULL_STYLE = "Alatsinainy 23 Novambra 2026 amin'ny roa ora tolakandro";
    private const string FRENCH_INVALID_FORMAT = "Cette valeur n'est pas écrite dans un format lisible.";

    public function testReadsUnixMillisecondsInMadagascarTime(): void
    {
        self::assertSame(self::NOVEMBER_24, MalagasyDate::fromMilliseconds(self::NOVEMBER_24_2025_19H)->day);
        self::assertSame(self::HOUR_IN_MADAGASCAR, MalagasyTime::fromMilliseconds(self::NOVEMBER_24_2025_19H)->hour);
        self::assertSame(self::HOUR_IN_MADAGASCAR, MalagasyDateTime::fromMilliseconds(self::NOVEMBER_24_2025_19H)->time->hour);
    }

    public function testRefusesMillisecondsOutsideTheWindow(): void
    {
        $this->expectException(MalagasyIntlException::class);

        MalagasyDate::fromMilliseconds(self::TOO_EARLY_MILLISECONDS);
    }

    public function testIgnoresSpacesAroundTextInputs(): void
    {
        self::assertSame(self::NOVEMBER_24, MalagasyDate::fromString(' 2025-11-24 ')->day);
        self::assertSame(self::AFTERNOON_HOUR, MalagasyTime::fromString(' 14:30 ')->hour);
        self::assertSame(self::AFTERNOON_HOUR, MalagasyDateTime::fromString(' 2026-11-23T14:30 ')->time->hour);
        self::assertSame('dimanjato sy arivo', NumberWords::spell(self::PADDED_AMOUNT));
        self::assertSame(self::THIRD_WORD, NumberWords::spellOrdinal(self::PADDED_DIGIT));
        self::assertSame(self::AMOUNT_DIGITS, Ariary::fromText(self::PADDED_AMOUNT)->digits);
    }

    public function testReadsAnOrdinalBack(): void
    {
        self::assertSame(self::THIRD, NumberWords::parseOrdinal(self::THIRD_WORD)->value());
        self::assertSame(self::THIRD, NumberWords::tryParseOrdinal(self::THIRD_WORD)?->value());
        self::assertTrue(NumberWords::safeParseOrdinal(self::THIRD_WORD)->success);
    }

    public function testRefusesWhatIsNotAnOrdinal(): void
    {
        self::assertNull(NumberWords::tryParseOrdinal(self::CARDINAL_WORD));
        self::assertSame(ErrorCode::InvalidType, NumberWords::safeParseOrdinal(self::THIRD)->error?->errorCode);
        self::assertSame(ErrorCode::InvalidFormat, NumberWords::safeParseOrdinal(self::CARDINAL_WORD)->error?->errorCode);
    }

    public function testReadsADateAndATimeBack(): void
    {
        self::assertSame(self::AFTERNOON_HOUR, MalagasyDateTime::parse(self::DATE_AND_TIME)->time->hour);
        self::assertSame(self::AFTERNOON_HOUR, MalagasyDateTime::tryParse(self::DATE_WITH_FULL_STYLE)?->time->hour);
        self::assertTrue(MalagasyDateTime::safeParse(self::DATE_AND_TIME, DateStyle::DEFAULT)->success);
    }

    public function testRefusesADateWithoutATime(): void
    {
        self::assertNull(MalagasyDateTime::tryParse(self::DATE_ALONE));
        self::assertSame(ErrorCode::InvalidType, MalagasyDateTime::safeParse(self::THIRD)->error?->errorCode);
    }

    public function testGroupsAnAmountBeingTyped(): void
    {
        self::assertSame("1\u{00A0}500,", Ariary::formatInput('Ar 1500,'));
        self::assertSame('0,5', Ariary::formatInput(',5'));
        self::assertSame('', Ariary::formatInput(''));
        self::assertSame(self::AMOUNT_WITH_DOT, Ariary::formatInput(self::AMOUNT_DIGITS, Grouping::Dot));
    }

    public function testGroupsAPhoneNumberBeingTyped(): void
    {
        self::assertSame('034 12 34', PhoneNumber::formatInput(self::NATIONAL_TYPED));
        self::assertSame('+261 34 1', PhoneNumber::formatInput(self::INTERNATIONAL_TYPED));
        self::assertSame(self::COUNTRY_CODE_TYPED, PhoneNumber::formatInput(self::COUNTRY_CODE_TYPED));
        self::assertSame(self::FOREIGN_TYPED, PhoneNumber::formatInput('+33 1'));
        self::assertSame('34 12', PhoneNumber::formatInput(self::BARE_NATIONAL_TYPED));
        self::assertSame('', PhoneNumber::formatInput(''));
    }

    public function testDescribesEveryErrorCodeInBothLanguages(): void
    {
        foreach (ErrorCode::cases() as $code) {
            foreach (MessageLocale::cases() as $locale) {
                self::assertNotSame('', $code->describe($locale));
            }
        }
    }

    public function testRefusesAnOrdinalThatSpellOrdinalDoesNotWrite(): void
    {
        self::assertNull(NumberWords::tryParseOrdinal(self::NOT_WRITTEN_ORDINAL));
    }

    public function testDescribesAnErrorForTheEndUser(): void
    {
        self::assertSame(self::FRENCH_INVALID_FORMAT, ErrorCode::InvalidFormat->describe(MessageLocale::French));
        self::assertSame('This value has the wrong type.', ErrorCode::InvalidType->describe());
    }
}
