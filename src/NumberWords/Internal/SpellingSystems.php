<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\NumberWords\Internal;

use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;

/**
 * Tells whether words are the spelling of a value in at least one number system.
 *
 * @internal not part of the public API
 */
final class SpellingSystems
{
    /**
     * Example: `SpellingSystems::spell(static fn(NumberSystem $system): string => 'telo', 'telo')` returns `true`.
     *
     * @param \Closure(NumberSystem): string $spell writes the value in a system
     */
    public static function spell(\Closure $spell, string $words): bool
    {
        foreach (NumberSystem::cases() as $system) {
            if ($spell($system) === $words) {
                return true;
            }
        }

        return false;
    }
}
