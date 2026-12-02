<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\NumberWords\Internal;

use Mdgascar\MalagasyIntl\ExactNumber;
use Mdgascar\MalagasyIntl\NumberWords\Generated\WordTables;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;

/**
 * Finds the whole number an ordinal spells (spec number-words rule 16). It is given the cardinal
 * reader and the ordinal writer, so it depends on neither the public class nor its internals.
 *
 * @internal not part of the public API; use `NumberWords::parseOrdinal()`
 */
final readonly class OrdinalParser
{
    private const string ONE = '1';
    private const string DECIMAL_POINT = '.';
    private const string ZERO = '0';

    /**
     * @param \Closure(string): ?ExactNumber $readCardinal reads cardinal words, or null
     * @param \Closure(string, NumberSystem): string $writeOrdinal writes the ordinal of whole digits
     */
    public function __construct(
        private \Closure $readCardinal,
        private \Closure $writeOrdinal,
    ) {}

    /**
     * The digits of the ordinal these words spell, or null when they spell none.
     *
     * Example: `$parser->digitsOf('fahatelo')` returns `'3'`.
     */
    public function digitsOf(string $text): ?string
    {
        $words = WordsNormaliser::normalise($text);
        if ($words === WordTables::ORDINAL_FIRST) {
            return self::ONE;
        }
        foreach ([WordTables::ORDINAL_PREFIX, WordTables::ORDINAL_PREFIX_BEFORE_VOWEL] as $prefix) {
            $digits = $this->wholeDigitsAfter($prefix, $words);
            if ($digits !== null && $this->isWrittenAs($digits, $words)) {
                return $digits;
            }
        }

        return null;
    }

    private function wholeDigitsAfter(string $prefix, string $words): ?string
    {
        if (!str_starts_with($words, $prefix)) {
            return null;
        }
        $digits = ($this->readCardinal)(substr($words, \strlen($prefix)))?->digits;
        $isWhole = $digits !== null && $digits !== self::ZERO && !str_contains($digits, self::DECIMAL_POINT);

        return $isWhole ? $digits : null;
    }

    private function isWrittenAs(string $digits, string $words): bool
    {
        foreach (NumberSystem::cases() as $system) {
            if (($this->writeOrdinal)($digits, $system) === $words) {
                return true;
            }
        }

        return false;
    }
}
