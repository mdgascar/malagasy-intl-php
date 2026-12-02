<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests;

use Mdgascar\MalagasyIntl\ReadableText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReadableTextTest extends TestCase
{
    private const int NUMBER_NOT_TEXT = 20261123;

    /**
     * @return iterable<string, array{ReadableText, mixed, bool}>
     */
    public static function readableTexts(): iterable
    {
        yield 'words' => [ReadableText::Words, 'iraika amby roapolo', true];
        yield 'words, not words' => [ReadableText::Words, 'abc', false];
        yield 'words, not text' => [ReadableText::Words, [], false];
        yield 'ordinal' => [ReadableText::Ordinal, 'fahatelo', true];
        yield 'ordinal, a cardinal' => [ReadableText::Ordinal, 'telo', false];
        yield 'date in digits' => [ReadableText::Date, '2026-11-23', true];
        yield 'date in words' => [ReadableText::Date, '23 Novambra 2026', true];
        yield 'date, not a day' => [ReadableText::Date, '2026-02-30', false];
        yield 'date, not text' => [ReadableText::Date, self::NUMBER_NOT_TEXT, false];
        yield 'time in digits' => [ReadableText::Time, '14:30', true];
        yield 'time in words' => [ReadableText::Time, "amin'ny roa ora sy telopolo minitra tolakandro", true];
        yield 'time, not an hour' => [ReadableText::Time, '25:00', false];
        yield 'date and time in digits' => [ReadableText::DateTime, '2026-11-23T14:30', true];
        yield 'date and time in words' => [ReadableText::DateTime, "23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro", true];
        yield 'date and time, a date only' => [ReadableText::DateTime, '2026-11-23', false];
    }

    #[DataProvider('readableTexts')]
    public function testReadsTheKindOfTextItNames(ReadableText $kind, mixed $value, bool $isReadable): void
    {
        self::assertSame($isReadable, $kind->isReadable($value));
    }
}
