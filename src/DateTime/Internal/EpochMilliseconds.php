<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\DateTime\Internal;

use Mdgascar\MalagasyIntl\DateTime\Generated\DateFormats;
use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;

/**
 * Reads a Unix time in milliseconds as a date and a time in Madagascar (spec date-time rule 11).
 *
 * @internal not part of the public API; use `MalagasyDate::fromMilliseconds()` and its siblings
 */
final class EpochMilliseconds
{
    private const int MILLISECONDS_PER_SECOND = 1000;
    private const string UNIX_SECONDS_PREFIX = '@';
    private const string OUT_OF_WINDOW = 'A whole number is read as Unix milliseconds only from %d to %d; seconds are not guessed.';
    private const string MINUTES_MODIFIER = '%+d minutes';

    /**
     * A date whose wall clock is the Madagascar time of the instant.
     *
     * Example: `EpochMilliseconds::inMadagascar(1764000000000)->format('G')` returns `'19'`.
     *
     * @throws MalagasyIntlException with `ErrorCode::InvalidType` outside the window of the rule
     */
    public static function inMadagascar(int $milliseconds): \DateTimeImmutable
    {
        if ($milliseconds < DateFormats::EPOCH_MIN_MILLISECONDS || $milliseconds > DateFormats::EPOCH_MAX_MILLISECONDS) {
            throw new MalagasyIntlException(
                ErrorCode::InvalidType,
                \sprintf(self::OUT_OF_WINDOW, DateFormats::EPOCH_MIN_MILLISECONDS, DateFormats::EPOCH_MAX_MILLISECONDS),
            );
        }

        return (new \DateTimeImmutable(self::UNIX_SECONDS_PREFIX . intdiv($milliseconds, self::MILLISECONDS_PER_SECOND)))
            ->modify(\sprintf(self::MINUTES_MODIFIER, DateFormats::MADAGASCAR_OFFSET_MINUTES));
    }
}
