<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests;

use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Malagasy;
use Mdgascar\MalagasyIntl\MessageLocale;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;
use PHPUnit\Framework\TestCase;

final class MalagasyTest extends TestCase
{
    private const int TWENTY_ONE = 21;
    private const string TWENTY_ONE_IN_WORDS = 'iraika amby roapolo';
    private const int THIRTY_MILLION = 30000000;
    private const string THIRTY_MILLION_TRADITIONAL = 'telo safatsiroa';
    private const int THIRD = 3;
    private const string THIRD_IN_WORDS = 'fahatelo';
    private const int AMOUNT = 1500;
    private const float DECIMAL_AMOUNT = 1500.5;
    private const string AMOUNT_TEXT = "1\u{00A0}500\u{00A0}Ar";
    private const string DECIMAL_AMOUNT_TEXT = "1\u{00A0}500,5\u{00A0}Ar";
    private const string DIGITS_AMOUNT = '1500';
    private const string AMOUNT_SYMBOL_FIRST = "Ar\u{00A0}1\u{00A0}500";
    private const string NATIONAL_PHONE = '0341234567';
    private const string TYPED_AMOUNT_GROUPED = "1\u{00A0}500";
    private const string TYPED_PHONE = '0341234';
    private const string TYPED_PHONE_GROUPED = '034 12 34';
    private const string NATIONAL_FORMATTED = '034 12 345 67';
    private const string INTERNATIONAL_FORMATTED = '+261 34 12 345 67';
    private const string DATE_TEXT = '2026-11-23';
    private const string DATE_IN_WORDS = '23 Novambra 2026';
    private const string NUMERIC_DATE = '23/11/2026';
    private const string TIME_TEXT = '14:30';
    private const string TIME_IN_WORDS = "amin'ny roa ora sy telopolo minitra tolakandro";
    private const string DATE_TIME_TEXT = '2026-11-23T14:30';
    private const int NOVEMBER_24_2025_19H = 1764000000000;
    private const string MILLISECONDS_DATE = '24 Novambra 2025';
    private const string MILLISECONDS_TIME = "amin'ny fito ora hariva";
    private const string MILLISECONDS_DATE_TIME = "24 Novambra 2025 amin'ny fito ora hariva";
    private const string FRENCH_FORMAT_MESSAGE = "Cette valeur n'est pas écrite dans un format lisible.";

    public function testWritesEveryKindOfValueTheMalagasyWay(): void
    {
        $mg = new Malagasy();

        self::assertSame(self::TWENTY_ONE_IN_WORDS, $mg->words(self::TWENTY_ONE));
        self::assertSame(self::THIRD_IN_WORDS, $mg->ordinal(self::THIRD));
        self::assertSame(self::AMOUNT_TEXT, $mg->money(self::AMOUNT));
        self::assertSame(self::DECIMAL_AMOUNT_TEXT, $mg->money(self::DECIMAL_AMOUNT));
        self::assertSame(self::AMOUNT_TEXT, $mg->money(self::DIGITS_AMOUNT));
        self::assertSame(self::NATIONAL_FORMATTED, $mg->phone(self::NATIONAL_PHONE));
        self::assertSame(self::NATIONAL_FORMATTED, $mg->phone(PhoneNumber::parse(self::NATIONAL_PHONE)));
        self::assertSame(self::DATE_IN_WORDS, $mg->date(self::DATE_TEXT));
        self::assertSame(self::TIME_IN_WORDS, $mg->time(self::TIME_TEXT));
        self::assertSame(self::DATE_IN_WORDS . ' ' . self::TIME_IN_WORDS, $mg->dateTime(self::DATE_TIME_TEXT));
    }

    public function testReadsUnixMillisecondsAndPhpDates(): void
    {
        $mg = new Malagasy();
        $phpDate = new \DateTimeImmutable(self::DATE_TIME_TEXT);

        self::assertSame(self::MILLISECONDS_DATE, $mg->date(self::NOVEMBER_24_2025_19H));
        self::assertSame(self::MILLISECONDS_TIME, $mg->time(self::NOVEMBER_24_2025_19H));
        self::assertSame(self::MILLISECONDS_DATE_TIME, $mg->dateTime(self::NOVEMBER_24_2025_19H));
        self::assertSame(self::DATE_IN_WORDS, $mg->date($phpDate));
        self::assertSame(self::TIME_IN_WORDS, $mg->time($phpDate));
        self::assertSame(self::DATE_IN_WORDS . ' ' . self::TIME_IN_WORDS, $mg->dateTime($phpDate));
    }

    public function testUsesTheSettings(): void
    {
        self::assertSame(self::THIRTY_MILLION_TRADITIONAL, (new Malagasy(system: NumberSystem::Traditional))->words(self::THIRTY_MILLION));
        self::assertSame(self::AMOUNT_SYMBOL_FIRST, (new Malagasy(ariary: new AriaryFormatSettings(symbolPosition: SymbolPosition::Before)))->money(self::AMOUNT));
        self::assertSame(self::INTERNATIONAL_FORMATTED, (new Malagasy(phoneFormat: PhoneNumberFormat::International))->phone(self::NATIONAL_PHONE));
        self::assertSame(self::NUMERIC_DATE, (new Malagasy(dateStyle: DateStyle::Numeric))->date(self::DATE_TEXT));
    }

    public function testGroupsFieldsWhileTheUserTypes(): void
    {
        $mg = new Malagasy();

        self::assertSame(self::TYPED_PHONE_GROUPED, $mg->phoneInput(self::TYPED_PHONE));
        self::assertSame(self::TYPED_AMOUNT_GROUPED, $mg->amountInput(self::DIGITS_AMOUNT));
    }

    public function testDescribesAnErrorForTheEndUser(): void
    {
        self::assertSame(self::FRENCH_FORMAT_MESSAGE, (new Malagasy())->error(ErrorCode::InvalidFormat, MessageLocale::French));
    }
}
