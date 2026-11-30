<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl;

/**
 * Outcome of a `safe…()` call (`safeParse()`, `safeSpell()`, `safeFromInt()`…): either the value
 * in `data`, or the rejection in `error` with its `errorCode`. Never throws. Same shape as `SafeParseResult` in malagasy-intl-js.
 *
 * Example:
 *
 *     $result = PhoneNumber::safeParse('031 12 345 67');
 *     $result->success;           // false
 *     $result->error?->errorCode; // ErrorCode::UnknownOperator
 *
 * @template-covariant T
 */
final readonly class SafeParseResult
{
    /**
     * @param T|null $data
     */
    private function __construct(
        public bool $success,
        public mixed $data,
        public ?MalagasyIntlException $error,
    ) {}

    /**
     * @internal built by the `safeParse()` methods
     *
     * @template V
     *
     * @param V $data
     *
     * @return self<V>
     */
    public static function success(mixed $data): self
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

    /**
     * @internal runs a call for the `safe…()` methods: its value, or the library error it threw.
     * Other errors are bugs and are thrown again.
     *
     * @template V
     *
     * @param \Closure(): V $run
     *
     * @return self<V>
     */
    public static function attempt(\Closure $run): self
    {
        try {
            return self::success($run());
        } catch (MalagasyIntlException $error) {
            return self::failure($error);
        }
    }
}
