<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\NumberWords\Internal;

use Mdgascar\MalagasyIntl\Internal\ExactDecimal;
use Mdgascar\MalagasyIntl\NumberWords\Generated\WordTables;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;

/**
 * Malagasy number words → every exact value they can stand for, as digit text. `NumberWords`
 * keeps the values that spell back to the same words; more than one left means the words are
 * ambiguous. Values are digit text, so every size stays exact.
 *
 * @internal not part of the public API; use `NumberWords::parse()`
 */
final class WordsToNumberParser
{
    private const int BASE = 10;
    private const string ZERO = '0';
    private const string ONE = '1';
    private const string WORD_SEPARATOR = ' ';
    /** A phrase alternates a word and a joiner: word, joiner, word, …. */
    private const int TOKENS_PER_STEP = 2;
    /** The longest phrase below 1000: three words and two joiners. */
    private const int MAX_PHRASE_TOKENS = 5;
    /** Readings kept per part: real words have one or two; more only in made-up text. */
    private const int MAX_READINGS = 8;
    /** The whole part and, at most, the decimals. */
    private const int MAX_PARTS = 2;
    private const string LARGEST_DIGIT = '9';

    /** @var array<string, list<string>> readings of each span, by "start:end" */
    private array $spans = [];

    /**
     * @param list<string> $tokens
     */
    private function __construct(
        private readonly array $tokens,
    ) {}

    /**
     * Every value normalised words can stand for, before checking which ones spell back to them.
     *
     * @return array{wholes: list<string>, decimals: list<string>|null} digit texts; decimals
     *                                                                   is null without "faingo"
     */
    public static function candidates(string $words): array
    {
        $parts = self::splitTokensOn(explode(self::WORD_SEPARATOR, $words), WordTables::DECIMAL_SEPARATOR);
        if (\count($parts) > self::MAX_PARTS) {
            return ['wholes' => [], 'decimals' => null];
        }

        return [
            'wholes' => self::wholeCandidates($parts[0]),
            'decimals' => isset($parts[1]) ? self::decimalCandidates($parts[1]) : null,
        ];
    }

    /**
     * A whole number: groups joined by "sy", or "aotra".
     *
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private static function wholeCandidates(array $tokens): array
    {
        if ($tokens === [WordTables::ZERO_WORD]) {
            return [self::ZERO];
        }
        $totals = [self::ZERO];
        foreach (self::splitTokensOn($tokens, WordTables::JOINER_BETWEEN_GROUPS) as $group) {
            $totals = self::capReadings(self::sumsOf($totals, self::groupCandidates($group)));
        }

        return $totals;
    }

    /**
     * @param list<string> $totals
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function sumsOf(array $totals, array $values): array
    {
        $sums = [];
        foreach ($totals as $total) {
            foreach ($values as $value) {
                $sums[] = ExactDecimal::add($total, $value);
            }
        }

        return $sums;
    }

    /**
     * After "faingo": one "aotra" per leading zero, then a whole number.
     *
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private static function decimalCandidates(array $tokens): array
    {
        $zeros = 0;
        while (($tokens[$zeros] ?? null) === WordTables::ZERO_WORD) {
            ++$zeros;
        }
        if ($zeros === \count($tokens)) {
            return [];
        }
        $prefix = str_repeat(self::ZERO, $zeros);

        return array_map(static fn(string $value): string => $prefix . $value, self::wholeCandidates(\array_slice($tokens, $zeros)));
    }

    /**
     * One group of a whole number: a count and a group word ("roa arivo"), or a phrase.
     *
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private static function groupCandidates(array $tokens): array
    {
        $last = \count($tokens) - 1;
        $exponent = self::exponentOf($tokens[$last] ?? '');
        if ($exponent === null) {
            $phrase = self::phraseValue($tokens);

            return $phrase === null ? [] : [$phrase];
        }
        $counts = $last === 0 ? [self::ONE] : (new self($tokens))->exactCounts(0, $last);

        return array_map(static fn(string $count): string => self::timesPowerOfTen($count, $exponent), $counts);
    }

    /**
     * Counts written exactly as a count is spelled before a group word.
     *
     * @return list<string>
     */
    private function exactCounts(int $start, int $end): array
    {
        $text = implode(self::WORD_SEPARATOR, \array_slice($this->tokens, $start, $end - $start));

        return array_values(array_filter(
            $this->candidateValues($start, $end),
            static fn(string $count): bool => SpellingSystems::spell(static fn(NumberSystem $system): string => CardinalSpeller::spellCount($count, $system), $text),
        ));
    }

    /**
     * Every value of tokens[start, end): a phrase, or parts joined by "amby" ending in a group.
     *
     * @return list<string>
     */
    private function candidateValues(int $start, int $end): array
    {
        $key = $start . ':' . $end;
        if (!isset($this->spans[$key])) {
            $phrase = self::phraseValue(\array_slice($this->tokens, $start, $end - $start));
            $this->spans[$key] = self::capReadings([...($phrase === null ? [] : [$phrase]), ...$this->candidatesEndingInGroup($start, $end)]);
        }

        return $this->spans[$key];
    }

    /**
     * "dimy arivo amby roa alina": whatever comes before an "amby", plus a count of the last
     * group. What comes before a group is always smaller than one of that group.
     *
     * @return list<string>
     */
    private function candidatesEndingInGroup(int $start, int $end): array
    {
        $word = $this->tokens[$end - 1];
        $exponent = self::exponentOf($word);
        if ($exponent === null) {
            return [];
        }
        [$first, $last] = $this->countStarts($start, $end, $word, $exponent);
        $found = [];
        for ($split = $first; $split <= $last; ++$split) {
            if ($split > $start && $this->tokens[$split - 1] !== WordTables::JOINER_BELOW_THOUSAND) {
                continue;
            }
            $lefts = $split === $start ? [self::ZERO] : $this->candidateValues($start, $split - 1);
            $counts = $split === $end - 1 ? [self::ONE] : $this->exactCounts($split, $end - 1);
            $found = [...$found, ...self::groupedSums($lefts, $counts, $exponent)];
        }

        return $found;
    }

    /**
     * Where the count of a group can start: a phrase below 1000 is at most five words, and the
     * part before the group is below one of it, so at most as long as the words of that.
     *
     * @return array{int, int}
     */
    private function countStarts(int $start, int $end, string $word, int $exponent): array
    {
        $hasPhraseCount = self::isPhraseCountGroup($word);
        $first = $hasPhraseCount ? max($start, $end - 1 - self::MAX_PHRASE_TOKENS) : $start;
        $largestLeft = str_repeat(self::LARGEST_DIGIT, $exponent);
        $maxLeftTokens = \count(explode(self::WORD_SEPARATOR, CardinalSpeller::spellCount($largestLeft, NumberSystem::Standard)));

        return [$first, min($end - 1, $start + $maxLeftTokens + 1)];
    }

    /**
     * @param list<string> $lefts
     * @param list<string> $counts
     *
     * @return list<string>
     */
    private static function groupedSums(array $lefts, array $counts, int $exponent): array
    {
        $sums = [];
        foreach ($lefts as $left) {
            if (\strlen($left) > $exponent) {
                continue;
            }
            foreach ($counts as $count) {
                $sums[] = ExactDecimal::add($left, self::timesPowerOfTen($count, $exponent));
            }
        }

        return $sums;
    }

    /**
     * "valo amby efapolo sy telonjato" is not one: a phrase alternates words below 1000 and
     * "amby" or "ambin'ny", and its value is their sum.
     *
     * @param list<string> $tokens
     */
    private static function phraseValue(array $tokens): ?string
    {
        $total = 0;
        foreach ($tokens as $index => $token) {
            $isJoinerPlace = $index % self::TOKENS_PER_STEP === 1;
            $isJoiner = $token === WordTables::JOINER_BELOW_THOUSAND || $token === WordTables::JOINER_UNITS_BEFORE_TEN;
            $value = self::phraseWordValue($token);
            if ($isJoinerPlace !== $isJoiner || (!$isJoinerPlace && $value === null)) {
                return null;
            }
            $total += $value ?? 0;
        }

        return \count($tokens) % self::TOKENS_PER_STEP === 1 ? (string) $total : null;
    }

    private static function phraseWordValue(string $word): ?int
    {
        if ($word === WordTables::UNIT_ONE_IN_COMPOUND) {
            return 1;
        }
        foreach ([WordTables::UNIT_WORDS, WordTables::TEN_WORDS, WordTables::HUNDRED_WORDS] as $place => $words) {
            $digit = array_search($word, $words, true);
            if ($digit !== false && $word !== '') {
                return $digit * self::BASE ** $place;
            }
        }

        return null;
    }

    /** The power of ten a group word stands for, in either system. */
    private static function exponentOf(string $word): ?int
    {
        foreach ([...WordTables::TRADITIONAL_SCALES, ...WordTables::SCALES] as $scale) {
            if ($scale['word'] === $word) {
                return $scale['exponent'];
            }
        }

        return null;
    }

    /** Every group but the largest takes a count below 1000; lavitrisa takes any count. */
    private static function isPhraseCountGroup(string $word): bool
    {
        foreach (WordTables::SCALES as $scale) {
            if ($scale['word'] === $word) {
                return $scale['countDigits'] !== null;
            }
        }

        return true;
    }

    private static function timesPowerOfTen(string $count, int $exponent): string
    {
        return $count . str_repeat(self::ZERO, $exponent);
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private static function capReadings(array $values): array
    {
        return \array_slice(array_values(array_unique($values)), 0, self::MAX_READINGS);
    }

    /**
     * @param list<string> $tokens
     *
     * @return non-empty-list<list<string>>
     */
    private static function splitTokensOn(array $tokens, string $separator): array
    {
        $parts = [[]];
        foreach ($tokens as $token) {
            if ($token === $separator) {
                $parts[] = [];
            } else {
                $parts[\count($parts) - 1][] = $token;
            }
        }

        return $parts;
    }
}
