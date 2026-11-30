<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary;

/**
 * Where the currency symbol goes when formatting.
 *
 * Example: `Ariary::fromInt(1500)->format(position: SymbolPosition::After)` returns `'1 500 Ar'`.
 */
enum SymbolPosition: string
{
    /** `1 500 Ar` (default, decision of 2026-11-29) */
    case After = 'after';

    /** `Ar 1 500` (as in CLDR) */
    case Before = 'before';

    /** The position used when none is given: after the amount. */
    public const self DEFAULT = self::After;
}
