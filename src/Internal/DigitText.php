<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Internal;

/**
 * Reads only the digits of typed text.
 *
 * @internal not part of the public API
 */
final class DigitText
{
    private const string NOT_A_DIGIT = '/[^0-9]/';

    /**
     * Example: `DigitText::only('Ar 1 500')` returns `'1500'`.
     */
    public static function only(string $text): string
    {
        return (string) preg_replace(self::NOT_A_DIGIT, '', $text);
    }
}
