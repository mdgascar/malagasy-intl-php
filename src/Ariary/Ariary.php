<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary;

use Mdgascar\MalagasyIntl\Ariary\Generated\CurrencyFormat;
use Mdgascar\MalagasyIntl\Ariary\Internal\AmountInputFormatter;
use Mdgascar\MalagasyIntl\Ariary\Internal\DigitGroups;
use Mdgascar\MalagasyIntl\Ariary\Internal\TypedAmountParser;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Internal\ExactDecimal;
use Mdgascar\MalagasyIntl\Internal\Outcome;
use Mdgascar\MalagasyIntl\Internal\SignedDigits;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\NumberWords\Internal\CardinalSpeller;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * An amount in Malagasy Ariary (MGA), whole or decimal.
 *
 * Example:
 *
 *     Ariary::fromInt(1500)->format();                   // 'Ar 1 500'
 *     Ariary::fromFloat(1500.5)->format();               // 'Ar 1 500,5'
 *     Ariary::fromInt(1500)->format(Grouping::Dot);      // 'Ar 1.500'
 *     Ariary::parse('1 500,50 Ar')->amount();            // 1500.5
 *     Ariary::fromInt(1500)->spell();                    // 'dimanjato sy arivo ariary'
 *     Ariary::fromFmg(7501)->amount();                   // 1500.2
 *
 * The amount is kept as its exact decimal `digits`, so nothing ever rounds: `amount()` gives an
 * int or float only when it holds every digit.
 */
final readonly class Ariary
{
    private const string POINT = '.';
    private const string ZERO = '/^0(?:\.0+)?$/D';
    private const string SAME_SEPARATORS = 'Grouping and decimal separators must be different characters.';
    private const string NEGATIVE_AMOUNT = 'Amounts in words and FMG conversions go from %d up.';
    /** Spec words rule 13: ASCII digits, then optionally a point and more digits. */
    private const string DECIMAL_TEXT = '/^[0-9]+(?:\.[0-9]+)?$/D';

    /**
     * @param string $digits canonical decimal text: `'1500.5'`
     */
    private function __construct(
        public string $digits,
    ) {}

    /**
     * A whole amount, up to PHP_INT_MAX on either side of 0 (the spec sets no maximum).
     *
     * Example: `Ariary::fromInt(1500)->amount()` is `1500`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` for PHP_INT_MIN, which has no exact opposite
     */
    public static function fromInt(int $amount): self
    {
        return new self(self::digitsOfNumber($amount));
    }

    /**
     * An amount given as plain decimal text, read exactly and with no upper limit, at most 100
     * characters (spec words rule 13).
     *
     * Example: `Ariary::fromText('1500.25')->format()` returns `'Ar 1 500,25'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for text that is not plain decimal
     */
    public static function fromText(string $amount): self
    {
        return new self(self::digitsOfText($amount));
    }

    /**
     * The amount as an int (whole) or float (with decimals).
     *
     * Example: `Ariary::parse('1 500,50 Ar')->amount()` returns `1500.5`.
     *
     * @throws MalagasyIntlException with `ErrorCode::PrecisionLoss` when neither an int nor a float
     *                          holds every digit; read `digits` instead
     */
    public function amount(): int|float
    {
        return self::toExactNumber($this->digits);
    }

    /**
     * An amount with decimals, up to 9 007 199 254 740 991 on either side of 0. A whole value is kept as an int.
     *
     * Example: `Ariary::fromFloat(1500.5)->format()` returns `'Ar 1 500,5'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` for NAN or INF,
     *                          `ErrorCode::OutOfRange` beyond 9 007 199 254 740 991 on either side of 0
     */
    public static function fromFloat(float $amount): self
    {
        return new self(self::digitsOfNumber($amount));
    }

    /**
     * Reads an amount such as `Ar 1 500`, `1.500 Ar`, `MGA 1500` or `1 500,50`. Without
     * `$grouping`, every Malagasy separator (spaces or dot) is read; the decimal separator is a
     * comma by default. For text in another convention, say so:
     * `Ariary::parse('1,500.50', Grouping::Comma, DecimalSeparator::Dot)`.
     *
     * Example: `Ariary::parse('1 500,50 Ar')->amount()` is `1500.5`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` (a plus sign, a dot as decimal point by
     *                          default), or `ErrorCode::InvalidType` when `$grouping` and
     *                          `$decimal` are the same character
     */
    public static function parse(string $text, ?Grouping $grouping = null, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): self
    {
        return Outcome::orThrow(self::parseText($text, $grouping, $decimal));
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryParse('1.5')` returns `null` (a dot is not a decimal point by default).
     */
    public static function tryParse(mixed $text, ?Grouping $grouping = null, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): ?self
    {
        return self::safeParse($text, $grouping, $decimal)->data;
    }

    /**
     * Like `parse()`, but never throws: returns the amount or the reason it was rejected.
     *
     * Example: `Ariary::safeParse('1.5')->error?->errorCode` is `ErrorCode::InvalidFormat`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeParse(mixed $text, ?Grouping $grouping = null, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): SafeParseResult
    {
        if (!\is_string($text)) {
            return SafeParseResult::failure(Outcome::notAString('amount'));
        }

        return Outcome::toResult(self::parseText($text, $grouping, $decimal));
    }

    /**
     * Converts old Malagasy francs (FMG), whole or decimal: 5 FMG = 1 Ar, exactly in decimal.
     *
     * Example: `Ariary::fromFmg(7501)->amount()` is `1500.2`.
     *
     * @param int|float|string $francs a number, or plain decimal text read exactly
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` below 0, `ErrorCode::InvalidType`
     *                          for NAN or INF, `ErrorCode::InvalidFormat` for text that is not
     *                          plain decimal
     */
    public static function fromFmg(int|float|string $francs): self
    {
        $digits = self::digitsOfInput($francs);
        self::assertNotNegative($digits);

        return new self(ExactDecimal::divide($digits, CurrencyFormat::FRANC_DIVISION_FACTOR));
    }

    /**
     * Writes an amount in old francs with the same layout as `format()`.
     *
     * Example: `Ariary::formatFmg(7500)` returns `'Fmg 7 500'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange`, or `ErrorCode::InvalidType` for NAN,
     *                          INF, or the same character for grouping and decimal
     */
    public static function formatFmg(int|float|string $francs, Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): string
    {
        return self::assembleAmountText(self::digitsOfInput($francs), CurrencyFormat::FRANC_SYMBOL, $position, self::separatorCharacters($grouping, $decimal));
    }

    /**
     * Writes an amount in old francs with the ISO code `MGF` instead of the symbol `Fmg`.
     *
     * Example: `Ariary::formatFmgCode(7500)` returns `'MGF 7 500'`.
     *
     * @throws MalagasyIntlException as `formatFmg()`
     */
    public static function formatFmgCode(int|float|string $francs, Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): string
    {
        return self::assembleAmountText(self::digitsOfInput($francs), CurrencyFormat::FRANC_CODE, $position, self::separatorCharacters($grouping, $decimal));
    }

    /**
     * Writes the amount the Malagasy way: `Ar 1 500,5`, with no-break spaces between digit
     * groups and a comma before the decimals. Other conventions are opt-in.
     *
     * Example: `Ariary::fromInt(1500)->format(Grouping::Dot, SymbolPosition::After)` returns `'1.500 Ar'`;
     * `Ariary::fromInt(1500)->format(currency: CurrencyDisplay::Code)` returns `'MGA 1 500'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` when `$grouping` and `$decimal` are the same character
     */
    public function format(Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT, CurrencyDisplay $currency = CurrencyDisplay::Symbol): string
    {
        $symbol = $currency === CurrencyDisplay::Code ? CurrencyFormat::CURRENCY_CODE : CurrencyFormat::CURRENCY_SYMBOL;

        return self::assembleAmountText($this->digits, $symbol, $position, self::separatorCharacters($grouping, $decimal));
    }

    /**
     * The text of an amount field as the user types it, grouped like `format()` groups it: only
     * digits and the decimal separator are kept (spec ariary rule 7). It never reads the amount, so
     * it never throws for the text.
     *
     * Example: `Ariary::formatInput('Ar 1500,')` returns `"1\u{00A0}500,"`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` when `$grouping` and `$decimal` are the same character
     */
    public static function formatInput(string $text, Grouping $grouping = Grouping::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): string
    {
        $separators = self::separatorCharacters($grouping, $decimal);

        return AmountInputFormatter::format($text, $separators['grouping'], $separators['decimal']);
    }

    /**
     * The amount in Malagasy words, followed by `ariary`; decimals follow `faingo`.
     *
     * Example: `Ariary::fromFloat(1500.5)->spell()` returns `'dimanjato sy arivo faingo dimy ariary'`;
     * `Ariary::fromInt(30_000_000)->spell(NumberSystem::Traditional)` returns `'telo safatsiroa ariary'`.
     */
    public function spell(NumberSystem $system = NumberSystem::Standard): string
    {
        self::assertNotNegative($this->digits);
        $parts = explode(self::POINT, $this->digits);

        return CardinalSpeller::spellWholeAndDecimals($parts[0], $parts[1] ?? null, $system) . ' ' . CurrencyFormat::CURRENCY_WORD;
    }

    /**
     * An amount given as plain decimal text, in Malagasy words followed by `ariary`, every digit
     * exact: for amounts too long for an int or float, such as on legal documents. Formatted
     * text (`'Ar 1 500'`) is read by `parse()` instead.
     *
     * Example: `Ariary::spellText('2000000000000000.9')` returns
     * `'roa tapitrisa lavitrisa faingo sivy ariary'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for text that is not plain decimal
     */
    public static function spellText(string $amount, NumberSystem $system = NumberSystem::Standard): string
    {
        return NumberWords::spell($amount, $system) . ' ' . CurrencyFormat::CURRENCY_WORD;
    }

    /**
     * The amount in old Malagasy francs: 1 Ar = 5 FMG, exactly in decimal.
     *
     * Example: `Ariary::fromFloat(0.07)->toFmg()` returns `0.35` (never `0.35000000000000003`).
     *
     * @throws MalagasyIntlException with `ErrorCode::PrecisionLoss` when neither an int nor a float
     *                          holds the francs exactly; use `toFmgDigits()` instead
     */
    public function toFmg(): int|float
    {
        return self::toExactNumber($this->toFmgDigits());
    }

    /**
     * The amount in old Malagasy francs as exact decimal text, of any size.
     *
     * Example: `Ariary::fromText('1500.07')->toFmgDigits()` returns `'7500.35'`.
     */
    public function toFmgDigits(): string
    {
        self::assertNotNegative($this->digits);

        return ExactDecimal::multiply($this->digits, CurrencyFormat::FRANCS_PER_ARIARY);
    }

    private static function parseText(string $text, ?Grouping $grouping, DecimalSeparator $decimal): self|MalagasyIntlException
    {
        if ($grouping?->separator() === $decimal->separator()) {
            return self::sameSeparatorsError();
        }
        $digits = TypedAmountParser::parseDigits($text, $grouping?->separator(), $decimal->separator());

        return $digits instanceof MalagasyIntlException ? $digits : new self(ExactDecimal::canonicalise($digits));
    }

    private static function toExactNumber(string $digits): int|float
    {
        $value = ExactDecimal::toNumber(SignedDigits::magnitude($digits));
        if ($value === null) {
            throw new MalagasyIntlException(
                ErrorCode::PrecisionLoss,
                \sprintf('%s does not fit an int or float exactly; read the exact digits instead.', $digits),
            );
        }

        return SignedDigits::isNegative($digits) ? -$value : $value;
    }

    private static function digitsOfInput(int|float|string $value): string
    {
        return \is_string($value) ? self::digitsOfText($value) : self::digitsOfNumber($value);
    }

    private static function digitsOfText(string $text): string
    {
        $trimmed = trim($text);
        $magnitude = SignedDigits::magnitude($trimmed);
        if (\strlen($trimmed) > CurrencyFormat::MAX_TEXT_LENGTH || preg_match(self::DECIMAL_TEXT, $magnitude) !== 1) {
            throw new MalagasyIntlException(
                ErrorCode::InvalidFormat,
                \sprintf('Amount text is digits with an optional .decimals, at most %d characters.', CurrencyFormat::MAX_TEXT_LENGTH),
            );
        }

        return self::withSign(SignedDigits::isNegative($trimmed), ExactDecimal::canonicalise($magnitude));
    }

    /** A number's exact digits: an int as it is, a float finite and within its exact range. */
    private static function digitsOfNumber(int|float $value): string
    {
        if (\is_float($value) && !is_finite($value)) {
            throw new MalagasyIntlException(ErrorCode::InvalidType, 'Amounts are finite numbers.');
        }
        if (!self::isWithinExactRange($value)) {
            throw new MalagasyIntlException(
                ErrorCode::OutOfRange,
                \sprintf('Amounts go up to %d, or to %d with decimals, on either side of 0.', PHP_INT_MAX, ExactDecimal::MAX_EXACT_FLOAT_INTEGER),
            );
        }

        return self::withSign($value < 0, ExactDecimal::fromNumber(abs($value)));
    }

    private static function isWithinExactRange(int|float $value): bool
    {
        $largest = \is_float($value) ? ExactDecimal::MAX_EXACT_FLOAT_INTEGER : PHP_INT_MAX;

        return abs($value) <= $largest && $value !== PHP_INT_MIN;
    }

    /** Digits with a minus sign in front when the amount is below zero; zero never gets one. */
    private static function withSign(bool $isNegative, string $digits): string
    {
        return $isNegative && preg_match(self::ZERO, $digits) !== 1 ? SignedDigits::negate($digits) : $digits;
    }

    /**
     * Amounts in words and FMG conversions stay from 0 (rules 5 and 6).
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` for a negative amount
     */
    private static function assertNotNegative(string $digits): void
    {
        if (SignedDigits::isNegative($digits)) {
            throw new MalagasyIntlException(ErrorCode::OutOfRange, \sprintf(self::NEGATIVE_AMOUNT, CurrencyFormat::MIN_AMOUNT));
        }
    }

    private static function sameSeparatorsError(): MalagasyIntlException
    {
        return new MalagasyIntlException(ErrorCode::InvalidType, self::SAME_SEPARATORS);
    }

    /**
     * @return array{grouping: string, decimal: string} the two characters, checked to differ
     */
    private static function separatorCharacters(Grouping $grouping, DecimalSeparator $decimal): array
    {
        if ($grouping->separator() === $decimal->separator()) {
            throw self::sameSeparatorsError();
        }

        return ['grouping' => $grouping->separator(), 'decimal' => $decimal->separator()];
    }

    /**
     * @param array{grouping: string, decimal: string} $separators
     */
    private static function assembleAmountText(string $digits, string $symbol, SymbolPosition $position, array $separators): string
    {
        $text = self::groupedAmount($digits, $separators);

        return match ($position) {
            SymbolPosition::Before => $symbol . CurrencyFormat::SYMBOL_SEPARATOR . $text,
            SymbolPosition::After => $text . CurrencyFormat::SYMBOL_SEPARATOR . $symbol,
        };
    }

    /**
     * @param array{grouping: string, decimal: string} $separators
     */
    private static function groupedAmount(string $digits, array $separators): string
    {
        $parts = explode(self::POINT, SignedDigits::magnitude($digits));
        $whole = DigitGroups::group($parts[0], $separators['grouping']);
        $unsigned = isset($parts[1]) ? $whole . $separators['decimal'] . $parts[1] : $whole;

        return SignedDigits::isNegative($digits) ? SignedDigits::negate($unsigned) : $unsigned;
    }

    /**
     * Like `fromInt()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeFromInt(1500)->success` is `true`; with `PHP_INT_MIN` it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromInt(int $amount): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromInt($amount));
    }

    /**
     * Like `fromInt()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryFromInt(1500)` returns an `Ariary`; with `PHP_INT_MIN` it returns `null`.
     */
    public static function tryFromInt(int $amount): ?self
    {
        return self::safeFromInt($amount)->data;
    }

    /**
     * Like `fromText()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeFromText('1500')->success` is `true`; with 'abc' it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromText(string $amount): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromText($amount));
    }

    /**
     * Like `fromText()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryFromText('1500')` returns an `Ariary`; with 'abc' it returns `null`.
     */
    public static function tryFromText(string $amount): ?self
    {
        return self::safeFromText($amount)->data;
    }

    /**
     * Like `fromFloat()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeFromFloat(1500.5)->success` is `true`; with INF it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromFloat(float $amount): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromFloat($amount));
    }

    /**
     * Like `fromFloat()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryFromFloat(1500.5)` returns an `Ariary`; with INF it returns `null`.
     */
    public static function tryFromFloat(float $amount): ?self
    {
        return self::safeFromFloat($amount)->data;
    }

    /**
     * Like `fromFmg()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeFromFmg(7500)->success` is `true`; with -5 it is `false`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeFromFmg(int|float|string $francs): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): self => self::fromFmg($francs));
    }

    /**
     * Like `fromFmg()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryFromFmg(7500)` returns an `Ariary`; with -5 it returns `null`.
     */
    public static function tryFromFmg(int|float|string $francs): ?self
    {
        return self::safeFromFmg($francs)->data;
    }

    /**
     * Like `formatFmg()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeFormatFmg(7500)->success` is `true`; with 'abc' it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeFormatFmg(int|float|string $francs, Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::formatFmg($francs, $grouping, $position, $decimal));
    }

    /**
     * Like `formatFmg()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryFormatFmg(7500)` returns `'Fmg 7 500'`; with 'abc' it returns `null`.
     */
    public static function tryFormatFmg(int|float|string $francs, Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): ?string
    {
        return self::safeFormatFmg($francs, $grouping, $position, $decimal)->data;
    }

    /**
     * Like `formatFmgCode()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeFormatFmgCode(7500)->success` is `true`; with 'abc' it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeFormatFmgCode(int|float|string $francs, Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::formatFmgCode($francs, $grouping, $position, $decimal));
    }

    /**
     * Like `formatFmgCode()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::tryFormatFmgCode(7500)` returns `'MGF 7 500'`; with 'abc' it returns `null`.
     */
    public static function tryFormatFmgCode(int|float|string $francs, Grouping $grouping = Grouping::DEFAULT, SymbolPosition $position = SymbolPosition::DEFAULT, DecimalSeparator $decimal = DecimalSeparator::DEFAULT): ?string
    {
        return self::safeFormatFmgCode($francs, $grouping, $position, $decimal)->data;
    }

    /**
     * Like `spellText()`, but returns the error instead of throwing it.
     *
     * Example: `Ariary::safeSpellText('1500')->success` is `true`; with 'abc' it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeSpellText(string $amount, NumberSystem $system = NumberSystem::Standard): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::spellText($amount, $system));
    }

    /**
     * Like `spellText()`, but returns `null` instead of throwing.
     *
     * Example: `Ariary::trySpellText('1500')` returns `'dimanjato sy arivo ariary'`; with 'abc' it returns `null`.
     */
    public static function trySpellText(string $amount, NumberSystem $system = NumberSystem::Standard): ?string
    {
        return self::safeSpellText($amount, $system)->data;
    }
}
