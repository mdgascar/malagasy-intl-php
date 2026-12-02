<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\NumberWords;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\ExactNumber;
use Mdgascar\MalagasyIntl\Internal\ExactDecimal;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\NumberWords\Generated\WordTables;
use Mdgascar\MalagasyIntl\NumberWords\Internal\CardinalSpeller;
use Mdgascar\MalagasyIntl\NumberWords\Internal\OrdinalParser;
use Mdgascar\MalagasyIntl\NumberWords\Internal\WordsNormaliser;
use Mdgascar\MalagasyIntl\NumberWords\Internal\WordsToNumberParser;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * Malagasy number words: cardinals, ordinals, and words read back into numbers.
 */
final class NumberWords
{
    private const string ONE = '1';
    private const string ZERO_DIGIT = '0';
    private const string DECIMAL_POINT = '.';
    /** Rule 13: ASCII digits, then optionally a point and more digits. Nothing else. */
    private const string DECIMAL_TEXT = '/^(?<whole>[0-9]+)(?:\.(?<decimals>[0-9]+))?$/D';
    private const string DIGIT_TEXT = '/^[0-9]+$/D';

    /**
     * Spells a number in Malagasy words, smallest part first, with `faingo` before the decimals.
     *
     * - An int is read whole, up to `PHP_INT_MAX`.
     * - A float is read with the decimals of its shortest exact form (`1.0` has none), up to
     *   9 007 199 254 740 991; above about 15 significant digits a float has already lost
     *   digits, so pass text instead.
     * - Text is plain decimal digits (`'2000000000000000.9'`), read exactly, at most 100
     *   characters (spec words rule 13).
     *
     * Examples: `NumberWords::spell(2026)` returns `'enina amby roapolo sy roa arivo'`,
     * `NumberWords::spell(3.14)` returns `"telo faingo efatra ambin'ny folo"`,
     * `NumberWords::spell(30_000_000, NumberSystem::Traditional)` returns `'telo safatsiroa'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` below 0 or above a float's exact
     *                          range, `ErrorCode::InvalidType` for NAN or INF, or
     *                          `ErrorCode::InvalidFormat` for text that is not plain decimal
     */
    public static function spell(int|float|string $number, NumberSystem $system = NumberSystem::Standard): string
    {
        return match (true) {
            \is_int($number) => self::spellInt($number, $system),
            \is_float($number) => self::spellFloat($number, $system),
            default => self::spellText($number, $system),
        };
    }

    private static function spellInt(int $value, NumberSystem $system): string
    {
        if ($value < WordTables::MIN_VALUE) {
            throw self::outOfRangeError(PHP_INT_MAX);
        }

        return self::spellDigits((string) $value, null, $system);
    }

    private static function spellText(string $text, NumberSystem $system): string
    {
        $text = trim($text);
        if (\strlen($text) > WordTables::MAX_TEXT_LENGTH || preg_match(self::DECIMAL_TEXT, $text, $match) !== 1) {
            throw new MalagasyIntlException(
                ErrorCode::InvalidFormat,
                \sprintf('NumberWords reads digits with an optional .decimals, at most %d characters.', WordTables::MAX_TEXT_LENGTH),
            );
        }
        $decimals = rtrim($match['decimals'] ?? '', self::ZERO_DIGIT);

        return self::spellDigits($match['whole'], $decimals === '' ? null : $decimals, $system);
    }

    private static function spellFloat(float $value, NumberSystem $system): string
    {
        if (!is_finite($value)) {
            throw new MalagasyIntlException(ErrorCode::InvalidType, 'NumberWords expects a finite number.');
        }
        if ($value < WordTables::MIN_VALUE || $value > ExactDecimal::MAX_EXACT_FLOAT_INTEGER) {
            throw self::outOfRangeError(ExactDecimal::MAX_EXACT_FLOAT_INTEGER);
        }
        $parts = explode(self::DECIMAL_POINT, ExactDecimal::fromNumber($value));

        return self::spellDigits($parts[0], $parts[1] ?? null, $system);
    }

    /** The whole digits, then "faingo" and the decimals when there are any. */
    private static function spellDigits(string $whole, ?string $decimals, NumberSystem $system): string
    {
        return CardinalSpeller::spellWholeAndDecimals($whole, $decimals, $system);
    }

    private static function outOfRangeError(int $max): MalagasyIntlException
    {
        return new MalagasyIntlException(
            ErrorCode::OutOfRange,
            \sprintf('NumberWords supports %d to %d.', WordTables::MIN_VALUE, $max),
        );
    }

    /**
     * The Malagasy ordinal of a whole number: `faha` before the cardinal words, `fah` before a
     * vowel, and `voalohany` for 1 (spec words rule 14).
     *
     * Examples: `NumberWords::spellOrdinal(3)` returns `'fahatelo'`, `spellOrdinal(4)` returns
     * `'fahefatra'`, `spellOrdinal(1)` returns `'voalohany'`.
     *
     * @param int|string $number a whole number from 1, or digit text read exactly
     *
     * @throws MalagasyIntlException with `ErrorCode::OutOfRange` below 1, or
     *                          `ErrorCode::InvalidFormat` for text that is not digits
     */
    public static function spellOrdinal(int|string $number, NumberSystem $system = NumberSystem::Standard): string
    {
        $digits = self::ordinalDigits($number);
        if ($digits === self::ONE) {
            return WordTables::ORDINAL_FIRST;
        }
        $cardinal = CardinalSpeller::spellWhole($digits, $system);
        $prefix = \in_array($cardinal[0], WordTables::VOWELS, true) ? WordTables::ORDINAL_PREFIX_BEFORE_VOWEL : WordTables::ORDINAL_PREFIX;

        return $prefix . $cardinal;
    }

    private static function ordinalDigits(int|string $number): string
    {
        $text = \is_string($number) ? trim($number) : (string) $number;
        if (\is_string($number) && (\strlen($text) > WordTables::MAX_TEXT_LENGTH || preg_match(self::DIGIT_TEXT, $text) !== 1)) {
            throw new MalagasyIntlException(
                ErrorCode::InvalidFormat,
                \sprintf('spellOrdinal reads whole digits, at most %d characters.', WordTables::MAX_TEXT_LENGTH),
            );
        }
        $digits = ltrim($text, self::ZERO_DIGIT);
        if ($digits === '' || $digits[0] === '-') {
            throw new MalagasyIntlException(ErrorCode::OutOfRange, 'Ordinals start at 1 (voalohany).');
        }

        return $digits;
    }

    /**
     * Reads an ordinal back into the whole number that `spellOrdinal()` writes as these words, in
     * either system (spec number-words rule 16).
     *
     * Example: `NumberWords::parseOrdinal('fahatelo')->value()` returns `3`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for words `spellOrdinal()` does not write
     */
    public static function parseOrdinal(string $text): ExactNumber
    {
        $digits = (new OrdinalParser(self::tryParse(...), self::spellOrdinal(...)))->digitsOf($text);
        if ($digits === null) {
            throw new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected an ordinal such as fahatelo, as spellOrdinal() writes it.');
        }

        return ExactNumber::fromDigits($digits);
    }

    /**
     * Like `parseOrdinal()`, but never throws.
     *
     * Example: `NumberWords::safeParseOrdinal('telo')->success` is `false`.
     *
     * @return SafeParseResult<ExactNumber>
     */
    public static function safeParseOrdinal(mixed $text): SafeParseResult
    {
        if (!\is_string($text)) {
            return SafeParseResult::failure(new MalagasyIntlException(ErrorCode::InvalidType, 'Expected the ordinal as a string.'));
        }

        return SafeParseResult::attempt(static fn(): ExactNumber => self::parseOrdinal($text));
    }

    /**
     * Like `parseOrdinal()`, but returns `null` instead of throwing.
     *
     * Example: `NumberWords::tryParseOrdinal('telo')` returns `null`.
     */
    public static function tryParseOrdinal(mixed $text): ?ExactNumber
    {
        return self::safeParseOrdinal($text)->data;
    }

    /**
     * Reads Malagasy number words back into the number that `spell()` writes as them, in either
     * system (spec words rule 15). Case, spacing, curly apostrophes and the older `ambin' ny`
     * and `amby ny` do not matter.
     *
     * Example: `NumberWords::parse('roa arivo')->value()` returns `2000`;
     * `NumberWords::parse('folo lavitrisa lavitrisa')->digits` is `'10000000000000000000'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` for words `spell()` does not
     *                          write, `ErrorCode::OutOfRange` above 15 digits
     */
    public static function parse(string $text): ExactNumber
    {
        $result = self::parseText($text);
        if ($result instanceof MalagasyIntlException) {
            throw $result;
        }

        return $result;
    }

    /**
     * Like `parse()`, but never throws.
     *
     * @return SafeParseResult<ExactNumber>
     */
    public static function safeParse(mixed $text): SafeParseResult
    {
        if (!\is_string($text)) {
            return SafeParseResult::failure(new MalagasyIntlException(ErrorCode::InvalidType, 'Expected the words as a string.'));
        }
        $result = self::parseText($text);

        return $result instanceof MalagasyIntlException ? SafeParseResult::failure($result) : SafeParseResult::success($result);
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     */
    public static function tryParse(mixed $text): ?ExactNumber
    {
        return self::safeParse($text)->data;
    }

    private static function parseText(string $text): ExactNumber|MalagasyIntlException
    {
        if (\strlen($text) > WordTables::MAX_WORDS_LENGTH) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, \sprintf('Words are at most %d characters.', WordTables::MAX_WORDS_LENGTH));
        }
        $words = WordsNormaliser::normalise($text);
        $readings = self::keepSpelledReadings($words);

        if ($readings === []) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected Malagasy number words, as spell() writes them.');
        }
        foreach ($readings as $reading) {
            if (!self::isReadable($reading)) {
                return new MalagasyIntlException(ErrorCode::OutOfRange, \sprintf('parse() reads up to %d digits before and after faingo.', WordTables::MAX_READ_DIGITS));
            }
        }

        return ExactNumber::fromDigits($readings[0]);
    }

    /** Rule 15: a whole part or decimals longer than this may be written the same for two numbers. */
    private static function isReadable(string $digits): bool
    {
        foreach (explode(self::DECIMAL_POINT, $digits) as $part) {
            if (\strlen($part) > WordTables::MAX_READ_DIGITS) {
                return false;
            }
        }

        return true;
    }

    /**
     * Every exact value whose spelling is these words: one, none, or (rarely) more.
     *
     * @return list<string>
     */
    private static function keepSpelledReadings(string $words): array
    {
        $read = WordsToNumberParser::candidates($words);
        $texts = [];
        foreach ($read['wholes'] as $whole) {
            foreach ($read['decimals'] ?? [''] as $decimals) {
                $texts[] = ExactDecimal::canonicalise($decimals === '' ? $whole : $whole . self::DECIMAL_POINT . $decimals);
            }
        }

        return array_values(array_filter(array_unique($texts), static function (string $text) use ($words): bool {
            $parts = explode(self::DECIMAL_POINT, $text);
            foreach (NumberSystem::cases() as $system) {
                if (CardinalSpeller::spellWholeAndDecimals($parts[0], $parts[1] ?? null, $system) === $words) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * Like `spell()`, but returns the error instead of throwing it.
     *
     * Example: `NumberWords::safeSpell(21)->success` is `true`; with -1 it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeSpell(int|float|string $number, NumberSystem $system = NumberSystem::Standard): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::spell($number, $system));
    }

    /**
     * Like `spell()`, but returns `null` instead of throwing.
     *
     * Example: `NumberWords::trySpell(21)` returns 'iraika amby roapolo'; with -1 it returns `null`.
     */
    public static function trySpell(int|float|string $number, NumberSystem $system = NumberSystem::Standard): ?string
    {
        return self::safeSpell($number, $system)->data;
    }

    /**
     * Like `spellOrdinal()`, but returns the error instead of throwing it.
     *
     * Example: `NumberWords::safeSpellOrdinal(3)->success` is `true`; with 0 it is `false`.
     *
     * @return SafeParseResult<string>
     */
    public static function safeSpellOrdinal(int|string $number, NumberSystem $system = NumberSystem::Standard): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): string => self::spellOrdinal($number, $system));
    }

    /**
     * Like `spellOrdinal()`, but returns `null` instead of throwing.
     *
     * Example: `NumberWords::trySpellOrdinal(3)` returns 'fahatelo'; with 0 it returns `null`.
     */
    public static function trySpellOrdinal(int|string $number, NumberSystem $system = NumberSystem::Standard): ?string
    {
        return self::safeSpellOrdinal($number, $system)->data;
    }
}
