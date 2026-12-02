<?php

// GENERATED: edit spec/ instead. Run `just codegen` to refresh.

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Generated;

/**
 * Lookup tables from spec/modules/date-time/data.yaml (spec 0.16.0).
 *
 * @internal
 */
final class DateFormats
{
    /** @var list<string> */
    public const array MONTH_NAMES = [
        '',
        'Janoary',
        'Febroary',
        'Martsa',
        'Aprily',
        'Mey',
        'Jona',
        'Jolay',
        'Aogositra',
        'Septambra',
        'Oktobra',
        'Novambra',
        'Desambra',
    ];

    /** @var list<string> */
    public const array MONTH_ABBREVIATIONS = [
        '',
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mey',
        'Jon',
        'Jol',
        'Aog',
        'Sep',
        'Okt',
        'Nov',
        'Des',
    ];

    /** @var list<string> */
    public const array WEEKDAY_NAMES = [
        '',
        'Alatsinainy',
        'Talata',
        'Alarobia',
        'Alakamisy',
        'Zoma',
        'Asabotsy',
        'Alahady',
    ];

    /** @var list<string> */
    public const array WEEKDAY_ABBREVIATIONS = [
        '',
        'Alats',
        'Tal',
        'Alar',
        'Alak',
        'Zom',
        'Asab',
        'Alah',
    ];

    public const int MIN_YEAR = 1;

    public const int MAX_YEAR = 9999;

    public const int MAX_READ_LENGTH = 64;

    public const int MAX_TIME_READ_LENGTH = 128;

    public const string DATE_TIME_PATTERN = '{1} {0}';

    public const string TIME_PREFIX = 'amin\'ny';

    public const string TIME_AFTER = 'sy';

    public const string TIME_HOUR_WORD = 'ora';

    public const string TIME_MINUTE_WORD = 'minitra';

    public const int MADAGASCAR_OFFSET_MINUTES = 180;

    public const int EPOCH_MIN_MILLISECONDS = 1000000000000;

    public const int EPOCH_MAX_MILLISECONDS = 7258118400000;

    /** @var list<string> */
    public const array DAY_PARTS = [
        'alina',
        'alina',
        'alina',
        'alina',
        'maraina',
        'maraina',
        'maraina',
        'maraina',
        'maraina',
        'maraina',
        'maraina',
        'maraina',
        'atoandro',
        'tolakandro',
        'tolakandro',
        'tolakandro',
        'tolakandro',
        'tolakandro',
        'hariva',
        'hariva',
        'alina',
        'alina',
        'alina',
        'alina',
    ];
}
