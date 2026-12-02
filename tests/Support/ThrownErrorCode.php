<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Support;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;

/**
 * The error code a call throws, so a test states the code and nothing about the message.
 */
final class ThrownErrorCode
{
    /**
     * @param \Closure(): mixed $call
     */
    public static function from(\Closure $call): ?ErrorCode
    {
        try {
            $call();
        } catch (MalagasyIntlException $exception) {
            return $exception->errorCode;
        }

        return null;
    }
}
