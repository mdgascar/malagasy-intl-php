<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\NumberWords\Internal;

use Mdgascar\MalagasyIntl\NumberWords\Generated\WordTables;

/**
 * Writes Malagasy number words in one canonical spelling before they are read.
 *
 * @internal not part of the public API
 */
final class WordsNormaliser
{
    private const string SPACES = '/[\s\p{Zs}]+/u';
    private const string APOSTROPHES = "/[\u{2018}\u{2019}\u{02BC}`\u{00B4}]/u";
    private const string PLAIN_APOSTROPHE = "'";
    private const string SPACE = ' ';
    /** Older spellings of "ambin'ny" (dictionary: "ambin' ny"; Assimil: "amby ny"). */
    private const string SPLIT_AMBINNY = "/\\bambin' ny\\b|\\bamby ny\\b/u";

    /**
     * Case, apostrophes, spacing and older spellings do not change the words.
     *
     * Example: `WordsNormaliser::normalise("  AMBIN' NY ")` returns `"ambin'ny"`.
     */
    public static function normalise(string $text): string
    {
        return (string) preg_replace(self::SPLIT_AMBINNY, WordTables::JOINER_UNITS_BEFORE_TEN, self::plainSpelling($text));
    }

    /**
     * Case, apostrophes and spacing do not change the words.
     *
     * Example: `WordsNormaliser::plainSpelling("  AMIN\u{2019}NY  ROA ")` returns `"amin'ny roa"`.
     */
    public static function plainSpelling(string $text): string
    {
        $words = mb_strtolower(trim((string) preg_replace(self::SPACES, self::SPACE, $text)));

        return (string) preg_replace(self::APOSTROPHES, self::PLAIN_APOSTROPHE, $words);
    }
}
