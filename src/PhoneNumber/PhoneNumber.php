<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\PhoneNumber;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\Internal\Outcome;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\PhoneNumber\Generated\NumberingPlan;
use Mdgascar\MalagasyIntl\PhoneNumber\Internal\NationalNumberGrouper;
use Mdgascar\MalagasyIntl\PhoneNumber\Internal\PhoneInputFormatter;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * A Malagasy phone number, mobile or fixed, that passed validation.
 *
 * Example:
 *
 *     $phone = PhoneNumber::parse('034 12 345 67');
 *     $phone->e164;                                    // '+261341234567'
 *     $phone->operator;                                // Operator::Yas
 *     $phone->type;                                    // PhoneLineType::Mobile
 *     PhoneNumber::parse('020 53 123 45')->area?->name; // 'Toamasina'
 *     $phone->format(PhoneNumberFormat::International); // '+261 34 12 345 67'
 */
final readonly class PhoneNumber
{
    /** Bounded so a parser that reads user input never scans unbounded text. */
    private const int MAX_INPUT_LENGTH = 32;
    /** Spaces (including Unicode spaces such as NBSP), dashes, dots and parentheses. */
    private const string SEPARATORS = '/[\s\p{Zs}().-]/u';
    /** A national significant number never starts with the trunk prefix 0 (ITU-T E.164). */
    private const string NATIONAL_NUMBER_DIGITS = '/^[1-9][0-9]*$/';

    private const string CHARACTER = '/./su';
    private const string KEEP_COUNTRY_CODE = '$1';
    /** The trunk zero in brackets after the country code: `+261 (0)34 ...`. */
    private const string TRUNK_AFTER_COUNTRY_CODE = '/^(\+' . NumberingPlan::COUNTRY_CODE . '|00' . NumberingPlan::COUNTRY_CODE . '|' . NumberingPlan::COUNTRY_CODE . ')\s*\(0\)/';
    /** Longest first: what may stand before the nine digits of a national number. */
    private const array NATIONAL_PREFIXES = [
        '+' . NumberingPlan::COUNTRY_CODE,
        NumberingPlan::INTERNATIONAL_PREFIX . NumberingPlan::COUNTRY_CODE,
        NumberingPlan::COUNTRY_CODE,
        NumberingPlan::TRUNK_PREFIX,
        '',
    ];
    private const string NOT_TEXT_OR_DIGITS = 'Expected the phone number as a string, or a whole number of digits.';
    private const string NOT_UTF8 = 'Phone numbers must be valid UTF-8 text.';
    private const string TOO_LONG = 'Phone numbers are at most %d characters.';
    private const string NOT_A_NUMBER = 'Expected a Malagasy number such as 034 12 345 67.';
    private const string UNASSIGNED_PREFIX = 'The prefix is not assigned to a Malagasy operator.';

    public string $e164;
    public ?PhoneArea $area;

    private function __construct(
        public string $nationalNumber,
        public Operator $operator,
        public PhoneLineType $type,
    ) {
        $this->e164 = '+' . NumberingPlan::COUNTRY_CODE . $nationalNumber;
        $this->area = self::findArea($nationalNumber);
    }

    /**
     * Reads a Malagasy phone number, mobile or fixed, written in any common way.
     *
     * Accepts `034 12 345 67`, `+261 34 12 345 67`, `00261…`, `261…` and `34 12 345 67`.
     * Example: `PhoneNumber::parse('+261 34 12 345 67')->nationalNumber` is `'341234567'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidFormat` or `ErrorCode::UnknownOperator`
     */
    public static function parse(int|string $input): self
    {
        return Outcome::orThrow(self::readInput($input));
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     *
     * Example: `PhoneNumber::tryParse('031 12 345 67')` returns `null`.
     */
    public static function tryParse(mixed $input): ?self
    {
        return self::safeParse($input)->data;
    }

    /**
     * Like `parse()`, but never throws: returns the number or the reason it was rejected.
     *
     * Example: `PhoneNumber::safeParse('031 12 345 67')->error?->errorCode` is
     * `ErrorCode::UnknownOperator`.
     *
     * @return SafeParseResult<self>
     */
    public static function safeParse(mixed $input): SafeParseResult
    {
        return Outcome::toResult(self::readInput($input));
    }

    /**
     * Tells whether the input is a valid Malagasy mobile or fixed number. Never throws.
     *
     * Example: `PhoneNumber::isValid('034 12 345 67')` returns `true`.
     */
    public static function isValid(mixed $input): bool
    {
        return self::readInput($input) instanceof self;
    }

    /**
     * Writes the number in a standard form.
     *
     * Example: `PhoneNumber::parse('+261341234567')->format(PhoneNumberFormat::National)`
     * returns `'034 12 345 67'`.
     */
    public function format(PhoneNumberFormat $format): string
    {
        return match ($format) {
            PhoneNumberFormat::E164 => $this->e164,
            PhoneNumberFormat::International => '+' . NumberingPlan::COUNTRY_CODE . ' ' . NationalNumberGrouper::group($this->nationalNumber),
            PhoneNumberFormat::National => NumberingPlan::TRUNK_PREFIX . NationalNumberGrouper::group($this->nationalNumber),
        };
    }

    private static function readInput(mixed $input): self|MalagasyIntlException
    {
        $text = self::textOf($input);

        return $text === null ? new MalagasyIntlException(ErrorCode::InvalidType, self::NOT_TEXT_OR_DIGITS) : self::parseText($text);
    }

    private static function parseText(string $input): self|MalagasyIntlException
    {
        $nationalNumber = self::readNationalNumber($input);
        if ($nationalNumber instanceof MalagasyIntlException) {
            return $nationalNumber;
        }
        $operator = self::operatorOf($nationalNumber);
        if ($operator === null) {
            return new MalagasyIntlException(ErrorCode::UnknownOperator, self::UNASSIGNED_PREFIX);
        }
        $prefix = substr($nationalNumber, 0, NumberingPlan::OPERATOR_PREFIX_LENGTH);
        $type = \in_array($prefix, NumberingPlan::FIXED_PREFIXES, true) ? PhoneLineType::Fixed : PhoneLineType::Mobile;

        return new self($nationalNumber, $operator, $type);
    }

    private static function operatorOf(string $nationalNumber): ?Operator
    {
        $prefix = substr($nationalNumber, 0, NumberingPlan::OPERATOR_PREFIX_LENGTH);
        $operatorId = NumberingPlan::OPERATOR_BY_PREFIX[$prefix] ?? null;
        $isUnassignedZone = $prefix === NumberingPlan::FIXED_ZONE_PREFIX
            && !\in_array($nationalNumber[NumberingPlan::OPERATOR_PREFIX_LENGTH], NumberingPlan::FIXED_ZONE_DIGITS, true);

        return $operatorId === null || $isUnassignedZone ? null : Operator::from($operatorId);
    }

    /** The town of a geographic number, as the plan lists it; the longest prefix comes first. */
    private static function findArea(string $nationalNumber): ?PhoneArea
    {
        foreach (NumberingPlan::AREAS as $area) {
            if (str_starts_with($nationalNumber, $area['prefix'])) {
                return new PhoneArea($area['name'], $area['province']);
            }
        }

        return null;
    }

    /** The text of a phone input: a string as it is, a whole number as its digits, else null. */
    private static function textOf(mixed $input): ?string
    {
        if (\is_int($input) && $input >= 0) {
            return (string) $input;
        }

        return \is_string($input) ? $input : null;
    }

    private static function readNationalNumber(string $input): string|MalagasyIntlException
    {
        $lengthError = self::lengthError($input);
        if ($lengthError !== null) {
            return $lengthError;
        }
        $withoutTrunk = (string) preg_replace(self::TRUNK_AFTER_COUNTRY_CODE, self::KEEP_COUNTRY_CODE, $input);
        $nationalNumber = self::stripNationalPrefix((string) preg_replace(self::SEPARATORS, '', $withoutTrunk));
        if ($nationalNumber === null || preg_match(self::NATIONAL_NUMBER_DIGITS, $nationalNumber) !== 1) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, self::NOT_A_NUMBER);
        }

        return $nationalNumber;
    }

    private static function lengthError(string $input): ?MalagasyIntlException
    {
        $length = preg_match_all(self::CHARACTER, $input);
        if ($length === false) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, self::NOT_UTF8);
        }

        return $length > self::MAX_INPUT_LENGTH ? new MalagasyIntlException(ErrorCode::InvalidFormat, \sprintf(self::TOO_LONG, self::MAX_INPUT_LENGTH)) : null;
    }

    private static function stripNationalPrefix(string $compact): ?string
    {
        foreach (self::NATIONAL_PREFIXES as $prefix) {
            if (str_starts_with($compact, $prefix) && \strlen($compact) === \strlen($prefix) + NumberingPlan::NATIONAL_NUMBER_LENGTH) {
                return substr($compact, \strlen($prefix));
            }
        }

        return null;
    }

    /**
     * The text of a phone field as the user types it, grouped like `format()` groups it: only digits
     * and a leading `+` are kept (spec phone-number rule 6). It never checks the number, so it never throws.
     *
     * Example: `PhoneNumber::formatInput('0341234')` returns `'034 12 34'`.
     */
    public static function formatInput(string $text): string
    {
        return PhoneInputFormatter::format($text);
    }
}
