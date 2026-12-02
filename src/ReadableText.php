<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl;

use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;

/**
 * The kinds of text the library reads back: number words, an ordinal, a date, a time and a date
 * with a time. The value of each case is the name the framework adapters use for their rule.
 *
 * Example: `ReadableText::Date->isReadable('2026-11-23')` is `true`.
 */
enum ReadableText: string
{
    case Words = 'mg_words';
    case Ordinal = 'mg_ordinal';
    case Date = 'mg_date';
    case Time = 'mg_time';
    case DateTime = 'mg_datetime';

    /**
     * Whether the core reads the value as this kind: digits (`2026-11-23`, `14:30`) or Malagasy
     * words (`23 Novambra 2026`, `iraika amby roapolo`).
     *
     * Example: `ReadableText::Ordinal->isReadable('fahatelo')` is `true`.
     */
    public function isReadable(mixed $value): bool
    {
        return match ($this) {
            self::Words => NumberWords::tryParse($value) !== null,
            self::Ordinal => NumberWords::tryParseOrdinal($value) !== null,
            self::Date => self::isText($value) && (MalagasyDate::tryFromString($value) ?? MalagasyDate::tryParse($value)) !== null,
            self::Time => self::isText($value) && (MalagasyTime::tryFromString($value) ?? MalagasyTime::tryParse($value)) !== null,
            self::DateTime => self::isText($value) && (MalagasyDateTime::tryFromString($value) ?? MalagasyDateTime::tryParse($value)) !== null,
        };
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    private static function isText(mixed $value): bool
    {
        return \is_string($value);
    }
}
