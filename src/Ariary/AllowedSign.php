<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary;

/**
 * Which amounts a validation accepts: from 0 up (the default, for prices and payments), or
 * negatives too (refunds, balances).
 *
 * Example: `AllowedSign::Any->accepts(Ariary::parse('-1 500 Ar'))` is `true`.
 */
enum AllowedSign
{
    private const string MINUS = '-';

    /** 0 and up: `-1 500 Ar` fails. */
    case NotNegative;

    /** Any amount, negatives included. */
    case Any;

    /**
     * Whether an amount passes: it was read, and its sign is allowed.
     *
     * Example: `AllowedSign::NotNegative->accepts(null)` is `false`.
     */
    public function accepts(?Ariary $amount): bool
    {
        if ($amount === null) {
            return false;
        }

        return $this === self::Any || !str_starts_with($amount->digits, self::MINUS);
    }
}
