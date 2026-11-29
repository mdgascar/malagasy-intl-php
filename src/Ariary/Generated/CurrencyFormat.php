<?php

// GENERATED: edit spec/ instead. Run `just codegen` to refresh.

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary\Generated;

/**
 * Lookup tables from spec/modules/ariary/data.yaml (spec 0.13.0).
 *
 * @internal
 */
final class CurrencyFormat
{
    public const string CURRENCY_SYMBOL = 'Ar';

    public const string CURRENCY_WORD = 'ariary';

    public const string SYMBOL_SEPARATOR = "\u{00a0}";

    public const int GROUP_SIZE = 3;

    /** @var list<string> */
    public const array READABLE_SEPARATORS = [
        ' ',
        "\u{00a0}",
        "\u{202f}",
        '.',
    ];

    /** @var list<string> */
    public const array CURRENCY_TOKENS = [
        'ariary',
        'mga',
        'ar',
    ];

    public const string FRANC_SYMBOL = 'Fmg';

    public const string FRANC_CODE = 'MGF';

    public const string CURRENCY_CODE = 'MGA';

    public const int FRANCS_PER_ARIARY = 5;

    public const int FRANC_DIVISION_FACTOR = 2;

    public const int MIN_AMOUNT = 0;

    public const int MAX_TEXT_LENGTH = 100;

    public const int MAX_READ_LENGTH = 329;
}
