<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\PhoneNumber;

use Mdgascar\MalagasyIntl\ErrorCode;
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
        $text = self::textOf($input);
        $result = $text === null
            ? new MalagasyIntlException(ErrorCode::InvalidType, 'Expected the phone number as a string, or a whole number of digits.')
            : self::parseText($text);
        if ($result instanceof MalagasyIntlException) {
            throw $result;
        }

        return $result;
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
        $text = self::textOf($input);
        if ($text === null) {
            return SafeParseResult::failure(new MalagasyIntlException(ErrorCode::InvalidType, 'Expected the phone number as a string, or a whole number of digits.'));
        }
        $result = self::parseText($text);

        return $result instanceof self ? SafeParseResult::success($result) : SafeParseResult::failure($result);
    }

    /**
     * Tells whether the input is a valid Malagasy mobile number. Never throws.
     *
     * Example: `PhoneNumber::isValid('034 12 345 67')` returns `true`.
     */
    public static function isValid(mixed $input): bool
    {
        $text = self::textOf($input);

        return $text !== null && self::parseText($text) instanceof self;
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

    private static function trunkAfterCountryCode(): string
    {
        $code = NumberingPlan::COUNTRY_CODE;

        return "/^(\\+{$code}|00{$code}|{$code})\\s*\\(0\\)/";
    }

    private static function parseText(string $input): self|MalagasyIntlException
    {
        $nationalNumber = self::readNationalNumber($input);
        if ($nationalNumber instanceof MalagasyIntlException) {
            return $nationalNumber;
        }
        $prefix = substr($nationalNumber, 0, NumberingPlan::OPERATOR_PREFIX_LENGTH);
        $operatorId = NumberingPlan::OPERATOR_BY_PREFIX[$prefix] ?? null;
        $isUnassignedZone = $prefix === NumberingPlan::FIXED_ZONE_PREFIX
            && !\in_array($nationalNumber[NumberingPlan::OPERATOR_PREFIX_LENGTH], NumberingPlan::FIXED_ZONE_DIGITS, true);
        if ($operatorId === null || $isUnassignedZone) {
            return new MalagasyIntlException(ErrorCode::UnknownOperator, 'The prefix is not assigned to a Malagasy operator.');
        }
        $type = \in_array($prefix, NumberingPlan::FIXED_PREFIXES, true) ? PhoneLineType::Fixed : PhoneLineType::Mobile;

        return new self($nationalNumber, Operator::from($operatorId), $type);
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
        $length = preg_match_all('/./su', $input);
        if ($length === false) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, 'Phone numbers must be valid UTF-8 text.');
        }
        if ($length > self::MAX_INPUT_LENGTH) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, \sprintf('Phone numbers are at most %d characters.', self::MAX_INPUT_LENGTH));
        }
        $withoutTrunk = (string) preg_replace(self::trunkAfterCountryCode(), '$1', $input);
        $nationalNumber = self::stripNationalPrefix((string) preg_replace(self::SEPARATORS, '', $withoutTrunk));
        if ($nationalNumber === null || preg_match(self::NATIONAL_NUMBER_DIGITS, $nationalNumber) !== 1) {
            return new MalagasyIntlException(ErrorCode::InvalidFormat, 'Expected a Malagasy number such as 034 12 345 67.');
        }

        return $nationalNumber;
    }

    private static function stripNationalPrefix(string $compact): ?string
    {
        $prefixes = ['+' . NumberingPlan::COUNTRY_CODE, NumberingPlan::INTERNATIONAL_PREFIX . NumberingPlan::COUNTRY_CODE, NumberingPlan::COUNTRY_CODE, NumberingPlan::TRUNK_PREFIX, ''];
        foreach ($prefixes as $prefix) {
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
