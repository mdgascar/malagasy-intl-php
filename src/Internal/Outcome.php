<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Internal;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * Turns what a reader returns, a value or a `MalagasyIntlException`, into the throwing and the
 * `safe…()` forms, so every reader decides once and the three forms stay the same.
 *
 * @internal not part of the public API
 */
final class Outcome
{
    private const string NOT_A_STRING = 'Expected the %s as a string.';

    /**
     * The value, or the error thrown.
     *
     * Example: `Outcome::orThrow(new MalagasyIntlException(ErrorCode::InvalidFormat, 'No'))` throws.
     *
     * @template T of object
     *
     * @param T|MalagasyIntlException $outcome
     *
     * @return T
     *
     * @throws MalagasyIntlException when the outcome is an error
     */
    public static function orThrow(object $outcome): object
    {
        if ($outcome instanceof MalagasyIntlException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * The value as a success, or the error as a failure.
     *
     * Example: `Outcome::toResult(new MalagasyIntlException(ErrorCode::InvalidFormat, 'No'))->success` is `false`.
     *
     * @template T of object
     *
     * @param T|MalagasyIntlException $outcome
     *
     * @return SafeParseResult<T>
     */
    public static function toResult(object $outcome): SafeParseResult
    {
        return $outcome instanceof MalagasyIntlException ? SafeParseResult::failure($outcome) : SafeParseResult::success($outcome);
    }

    /**
     * The error for an input that is not a string.
     *
     * Example: `Outcome::notAString('date')->errorCode` is `ErrorCode::InvalidType`.
     */
    public static function notAString(string $subject): MalagasyIntlException
    {
        return new MalagasyIntlException(ErrorCode::InvalidType, \sprintf(self::NOT_A_STRING, $subject));
    }
}
