<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Internal;

use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;

/**
 * Reads the fields of a date written in one style. Each CLDR pattern letter of the style
 * becomes a capture: names by their index, numbers as people type them (one or two digits for
 * day and month, up to four for the year).
 *
 * @internal not part of the public API; use `MalagasyDate::parse()`
 */
final class DateStyleMatcher
{
    private const string PATTERN_PART = '/' . PatternToken::ALTERNATION . '|\s+|[^\sEMdy]+/';
    private const string DAY_OR_MONTH = '([0-9]{1,2})';
    private const string YEAR = '([0-9]{1,4})';
    private const string ANY_SPACE = '[\s\p{Zs}]+';
    private const string SLASH = '/';
    private const string NUMERIC_SEPARATOR = '[\/.-]';
    private const string WHITESPACE = '/^\s+$/';
    private const string FIELD_YEAR = 'year';
    private const string FIELD_MONTH = 'month';
    private const string FIELD_DAY = 'day';
    private const string FIELD_WEEKDAY = 'weekday';

    /**
     * The fields the text holds in this style, or null when it is not written in it.
     *
     * @return array{year: int, month: int, day: int, weekday: int|null}|null
     */
    public static function match(string $text, DateStyle $style): ?array
    {
        [$pattern, $tokens] = self::compilePattern($style->pattern());
        if (preg_match($pattern, $text, $match) !== 1) {
            return null;
        }
        $fields = [self::FIELD_WEEKDAY => null];
        foreach ($tokens as $index => $token) {
            $fields[self::fieldOfToken($token)] = self::tokenValue($token, $match[$index + 1]);
        }

        return [
            'year' => $fields[self::FIELD_YEAR] ?? 0,
            'month' => $fields[self::FIELD_MONTH] ?? 0,
            'day' => $fields[self::FIELD_DAY] ?? 0,
            'weekday' => $fields[self::FIELD_WEEKDAY],
        ];
    }

    /**
     * @return array{string, list<PatternToken>} the pattern, and the letters in capture order
     */
    private static function compilePattern(string $stylePattern): array
    {
        preg_match_all(self::PATTERN_PART, $stylePattern, $parts);
        $tokens = [];
        $source = '';
        foreach ($parts[0] as $part) {
            $token = PatternToken::tryFrom($part);
            if ($token === null) {
                $source .= self::literalPattern($part);
                continue;
            }
            $tokens[] = $token;
            $source .= self::capturePattern($token);
        }

        return ['/^' . $source . '$/iu', $tokens];
    }

    private static function literalPattern(string $part): string
    {
        return match (true) {
            preg_match(self::WHITESPACE, $part) === 1 => self::ANY_SPACE,
            $part === self::SLASH => self::NUMERIC_SEPARATOR,
            default => preg_quote($part, '/'),
        };
    }

    private static function capturePattern(PatternToken $token): string
    {
        return match ($token) {
            PatternToken::WeekdayName, PatternToken::MonthName, PatternToken::MonthAbbreviation => self::namesAlternation(self::namesOf($token)),
            PatternToken::MonthTwoDigits, PatternToken::DayTwoDigits, PatternToken::Day => self::DAY_OR_MONTH,
            PatternToken::Year => self::YEAR,
        };
    }

    private static function fieldOfToken(PatternToken $token): string
    {
        return match ($token) {
            PatternToken::WeekdayName => self::FIELD_WEEKDAY,
            PatternToken::MonthName, PatternToken::MonthAbbreviation, PatternToken::MonthTwoDigits => self::FIELD_MONTH,
            PatternToken::DayTwoDigits, PatternToken::Day => self::FIELD_DAY,
            PatternToken::Year => self::FIELD_YEAR,
        };
    }

    /**
     * @return list<string> the names a letter of names stands for, index 0 is ''
     */
    private static function namesOf(PatternToken $token): array
    {
        return match ($token) {
            PatternToken::WeekdayName => DateFormats::WEEKDAY_NAMES,
            PatternToken::MonthName => DateFormats::MONTH_NAMES,
            default => DateFormats::MONTH_ABBREVIATIONS,
        };
    }

    /** The number a capture stands for: a name's index, or the digits. */
    private static function tokenValue(PatternToken $token, string $text): int
    {
        $isName = $token === PatternToken::WeekdayName || $token === PatternToken::MonthName || $token === PatternToken::MonthAbbreviation;
        if (!$isName) {
            return (int) $text;
        }
        $index = array_search(mb_strtolower($text), array_map(mb_strtolower(...), self::namesOf($token)), true);

        return \is_int($index) ? $index : 0;
    }

    /**
     * @param list<string> $names index 0 is ''
     */
    private static function namesAlternation(array $names): string
    {
        $quoted = array_map(static fn(string $name): string => preg_quote($name, '/'), array_filter($names, static fn(string $name): bool => $name !== ''));

        return '(' . implode('|', $quoted) . ')';
    }
}
