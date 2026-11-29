<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\NumberWords\Internal;

use Mdgascar\MalagasyIntl\NumberWords\Generated\WordTables;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;

/**
 * Whole numbers in words, from their decimal digits, so counts of any length stay exact.
 *
 * @internal not part of the public API; use `NumberWords`
 */
final class CardinalSpeller
{
    private const int BASE = 10;
    private const int HUNDRED = self::BASE * self::BASE;
    private const int BELOW_THOUSAND_DIGITS = 3;
    private const string ONE = '1';
    private const string ZERO_DIGIT = '0';

    /**
     * A whole number in words, groups joined by "sy", smallest first:
     * `'2586'` → `'enina amby valopolo sy dimanjato sy roa arivo'`.
     */
    public static function spellWhole(string $digits, NumberSystem $system): string
    {
        $significant = ltrim($digits, self::ZERO_DIGIT);
        if ($significant === '') {
            return WordTables::ZERO_WORD;
        }

        return self::spellGroups($significant, self::scalesOfSystem($significant, $system), NumberPlacement::Standalone);
    }

    /**
     * A count as it is written before a group word, every part joined by "amby" (rule 6):
     * `'25000'` → `'dimy arivo amby roa alina'`.
     */
    public static function spellCount(string $count, NumberSystem $system): string
    {
        $scales = $system === NumberSystem::Traditional ? WordTables::TRADITIONAL_SCALES : WordTables::SCALES;

        return self::spellGroups($count, $scales, NumberPlacement::CountBeforeGroup);
    }

    /**
     * The whole digits, then "faingo" and the decimals when there are any. Each leading zero
     * after the point is "aotra"; the rest reads as a whole number.
     */
    public static function spellWholeAndDecimals(string $whole, ?string $decimals, NumberSystem $system): string
    {
        $words = self::spellWhole($whole, $system);
        if ($decimals === null) {
            return $words;
        }
        $significant = ltrim($decimals, self::ZERO_DIGIT);
        $zeros = array_fill(0, \strlen($decimals) - \strlen($significant), WordTables::ZERO_WORD);

        return \sprintf('%s %s %s', $words, WordTables::DECIMAL_SEPARATOR, implode(' ', [...$zeros, self::spellWhole($significant, $system)]));
    }

    /**
     * Rule 12: a number longer than the traditional names reach is read with the standard scales.
     *
     * @return non-empty-list<array{word: string, exponent: int, countDigits: int|null}>
     */
    private static function scalesOfSystem(string $digits, NumberSystem $system): array
    {
        if ($system === NumberSystem::Standard) {
            return WordTables::SCALES;
        }
        $largest = WordTables::TRADITIONAL_SCALES[\count(WordTables::TRADITIONAL_SCALES) - 1];
        $reach = $largest['exponent'] + $largest['countDigits'];

        return \strlen($digits) > $reach ? WordTables::SCALES : WordTables::TRADITIONAL_SCALES;
    }

    /**
     * @param non-empty-list<array{word: string, exponent: int, countDigits: int|null}> $scales
     */
    private static function spellGroups(string $significant, array $scales, NumberPlacement $placement): string
    {
        $upper = [];
        foreach ($scales as $scale) {
            $upper[] = self::spellScaleGroup($significant, $scale, $scales);
        }
        $upper = array_values(array_filter($upper, static fn(string $word): bool => $word !== ''));
        $joiner = $placement === NumberPlacement::CountBeforeGroup ? WordTables::JOINER_BELOW_THOUSAND : WordTables::JOINER_BETWEEN_GROUPS;
        $lowest = self::spellBelowThousand((int) substr($significant, -self::BELOW_THOUSAND_DIGITS), $placement, $upper === [] ? '' : $joiner);

        return self::joinWords([$lowest, ...$upper], $joiner);
    }

    /**
     * Rule 4: the part below 100 joins exactly 100 with "amby" and 200–900 with "sy"; inside a
     * count every join is "amby". "iraika" replaces "iray" right before "amby" or "ambin'ny".
     */
    private static function spellBelowThousand(int $value, NumberPlacement $placement, string $nextJoiner): string
    {
        $units = self::digitAt($value, 1);
        $tens = self::digitAt($value, self::BASE);
        $hundreds = self::digitAt($value, self::HUNDRED);
        $joiner = $placement === NumberPlacement::CountBeforeGroup || $hundreds === 1 ? WordTables::JOINER_BELOW_THOUSAND : WordTables::JOINER_BETWEEN_GROUPS;
        $afterUnits = $tens > 0 || $hundreds > 0 ? $joiner : $nextJoiner;
        $isOneBeforeAmby = $units === 1 && ($tens > 0 || $afterUnits === WordTables::JOINER_BELOW_THOUSAND);
        $unitWord = $isOneBeforeAmby ? WordTables::UNIT_ONE_IN_COMPOUND : WordTables::UNIT_WORDS[$units];

        return self::joinWords([self::spellBelowHundred($unitWord, $units, $tens), WordTables::HUNDRED_WORDS[$hundreds]], $joiner);
    }

    /** 11–19 join with "ambin'ny"; other units join tens with "amby". */
    private static function spellBelowHundred(string $unitWord, int $units, int $tens): string
    {
        if ($tens === 1 && $units > 0) {
            return \sprintf('%s %s %s', $unitWord, WordTables::JOINER_UNITS_BEFORE_TEN, WordTables::TEN_WORDS[1]);
        }

        return self::joinWords([$unitWord, WordTables::TEN_WORDS[$tens]], WordTables::JOINER_BELOW_THOUSAND);
    }

    /**
     * A group's count and word, '' when the group is absent. A count of one is bare only for
     * arivo (rule 7).
     *
     * @param array{word: string, exponent: int, countDigits: int|null}                   $scale
     * @param non-empty-list<array{word: string, exponent: int, countDigits: int|null}> $scales
     */
    private static function spellScaleGroup(string $digits, array $scale, array $scales): string
    {
        $end = \strlen($digits) - $scale['exponent'];
        if ($end <= 0) {
            return '';
        }
        $start = $scale['countDigits'] === null ? 0 : max(0, $end - $scale['countDigits']);
        $count = ltrim(substr($digits, $start, $end - $start), self::ZERO_DIGIT);
        if ($count === '') {
            return '';
        }
        if ($count === self::ONE && $scale['exponent'] === WordTables::SCALES[0]['exponent']) {
            return $scale['word'];
        }

        return self::spellGroups($count, $scales, NumberPlacement::CountBeforeGroup) . ' ' . $scale['word'];
    }

    private static function digitAt(int $value, int $place): int
    {
        return intdiv($value, $place) % self::BASE;
    }

    /**
     * @param list<string> $words
     */
    private static function joinWords(array $words, string $joiner): string
    {
        return implode(" {$joiner} ", array_values(array_filter($words, static fn(string $word): bool => $word !== '')));
    }
}
