<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl;

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\AriaryFormatSettings;
use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;

/**
 * Every writer of the library with the app's settings built in: choose once, then plain calls
 * everywhere.
 *
 * Example:
 *
 *     $mg = new Malagasy(phoneFormat: PhoneNumberFormat::International);
 *     $mg->words(21);              // 'iraika amby roapolo'
 *     $mg->phone('0341234567');    // '+261 34 12 345 67'
 */
final readonly class Malagasy
{
    public function __construct(
        private NumberSystem $system = NumberSystem::Standard,
        private AriaryFormatSettings $ariary = new AriaryFormatSettings(),
        private PhoneNumberFormat $phoneFormat = PhoneNumberFormat::National,
        private DateStyle $dateStyle = DateStyle::DEFAULT,
    ) {}

    /**
     * A number in words.
     *
     * Example: `(new Malagasy())->words(21)` returns `'iraika amby roapolo'`.
     */
    public function words(int|float|string $number): string
    {
        return NumberWords::spell($number, $this->system);
    }

    /**
     * A whole number as an ordinal.
     *
     * Example: `(new Malagasy())->ordinal(3)` returns `'fahatelo'`.
     */
    public function ordinal(int|string $number): string
    {
        return NumberWords::spellOrdinal($number, $this->system);
    }

    /**
     * An amount of money in the configured layout; text is plain decimal digits.
     *
     * Example: `(new Malagasy())->money(1500)` returns `"1\u{00A0}500\u{00A0}Ar"`.
     */
    public function money(int|float|string $amount): string
    {
        $ariary = match (true) {
            \is_int($amount) => Ariary::fromInt($amount),
            \is_float($amount) => Ariary::fromFloat($amount),
            default => Ariary::fromText($amount),
        };

        return $this->ariary->format($ariary);
    }

    /**
     * A phone number in the configured format.
     *
     * Example: `(new Malagasy())->phone('0341234567')` returns `'034 12 345 67'`.
     */
    public function phone(int|string|PhoneNumber $phone): string
    {
        return ($phone instanceof PhoneNumber ? $phone : PhoneNumber::parse($phone))->format($this->phoneFormat);
    }

    /**
     * A date in the configured style: ISO text, Unix milliseconds or a PHP date.
     *
     * Example: `(new Malagasy())->date('2026-11-23')` returns `'23 Novambra 2026'`.
     */
    public function date(int|string|\DateTimeInterface $date): string
    {
        $written = match (true) {
            \is_int($date) => MalagasyDate::fromMilliseconds($date),
            \is_string($date) => MalagasyDate::fromString($date),
            default => MalagasyDate::fromDateTime($date),
        };

        return $written->format($this->dateStyle);
    }

    /**
     * A time of day in words: text, Unix milliseconds or a PHP date.
     *
     * Example: `(new Malagasy())->time('14:30')` returns `"amin'ny roa ora sy telopolo minitra tolakandro"`.
     */
    public function time(int|string|\DateTimeInterface $time): string
    {
        $written = match (true) {
            \is_int($time) => MalagasyTime::fromMilliseconds($time),
            \is_string($time) => MalagasyTime::fromString($time),
            default => MalagasyTime::fromDateTime($time),
        };

        return $written->spell();
    }

    /**
     * A date and a time, the date in the configured style.
     *
     * Example: `(new Malagasy())->dateTime('2026-11-23T14:30')` returns the date, then the time in words.
     */
    public function dateTime(int|string|\DateTimeInterface $dateTime): string
    {
        $written = match (true) {
            \is_int($dateTime) => MalagasyDateTime::fromMilliseconds($dateTime),
            \is_string($dateTime) => MalagasyDateTime::fromString($dateTime),
            default => MalagasyDateTime::fromDateTime($dateTime),
        };

        return $written->spell($this->dateStyle);
    }

    /**
     * A phone field as the user types it, grouped like a finished number.
     *
     * Example: `(new Malagasy())->phoneInput('0341234')` returns `'034 12 34'`.
     */
    public function phoneInput(string $text): string
    {
        return PhoneNumber::formatInput($text);
    }

    /**
     * An amount field as the user types it, grouped with the configured separators.
     *
     * Example: `(new Malagasy())->amountInput('1500')` returns `"1\u{00A0}500"`.
     */
    public function amountInput(string $text): string
    {
        return $this->ariary->formatInput($text);
    }

    /**
     * A message for the end user of a form.
     *
     * Example: `(new Malagasy())->error(ErrorCode::InvalidFormat, MessageLocale::French)`.
     */
    public function error(ErrorCode $code, MessageLocale $locale = MessageLocale::English): string
    {
        return $code->describe($locale);
    }
}
