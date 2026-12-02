<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Support;

/**
 * Seeded randomness, so a failing property test fails the same way every run.
 */
final class Randomness
{
    private const int SEED = 2026;

    public static function seed(): void
    {
        mt_srand(self::SEED);
    }

    /**
     * @template T
     *
     * @param non-empty-list<T> $choices
     *
     * @return T
     */
    public static function pick(array $choices): mixed
    {
        return $choices[mt_rand(0, \count($choices) - 1)];
    }

    /**
     * Characters of the alphabet in random order, between none and `$maxLength` of them.
     */
    public static function text(string $alphabet, int $maxLength): string
    {
        $characters = preg_split('//u', $alphabet, -1, \PREG_SPLIT_NO_EMPTY);
        $text = '';
        for ($index = mt_rand(0, $maxLength); $index > 0; --$index) {
            $text .= self::pick($characters === false || $characters === [] ? [''] : $characters);
        }

        return $text;
    }
}
