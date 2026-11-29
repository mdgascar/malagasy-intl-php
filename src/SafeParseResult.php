<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl;

/**
 * Outcome of a `safeParse()` call: either the parsed value in `data`, or the rejection in
 * `error` with its `errorCode`. Never throws. Same shape as `SafeParseResult` in malagasy-intl-js.
 *
 * Example:
 *
 *     $result = PhoneNumber::safeParse('031 12 345 67');
 *     $result->success;           // false
 *     $result->error?->errorCode; // ErrorCode::UnknownOperator
 *
 * @template-covariant T of object
 */
final readonly class SafeParseResult
{
    /**
     * @param T|null $data
     */
    private function __construct(
        public bool $success,
        public ?object $data,
        public ?MalagasyIntlException $error,
    ) {}

    /**
     * @internal built by the `safeParse()` methods
     *
     * @template V of object
     *
     * @param V $data
     *
     * @return self<V>
     */
    public static function success(object $data): self
    {
        return new self(true, $data, null);
    }

    /**
     * @internal built by the `safeParse()` methods
     *
     * @return self<never>
     */
    public static function failure(MalagasyIntlException $error): self
    {
        /** @var self<never> $failure */
        $failure = new self(false, null, $error);

        return $failure;
    }
}
