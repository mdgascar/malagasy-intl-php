<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Conformance;

/**
 * Reads the spec `options` of a vector. An option that does not exist is an error: `ValueError`,
 * which the conformance run reports as INVALID_TYPE (docs/adr/0002).
 */
final class SpecOptions
{
    private const string AS_OPTION = 'as';
    private const string AS_NUMBER = 'number';
    private const string AS_TEXT = 'text';

    /**
     * The options, after checking that every one is known.
     *
     * @param array<mixed> $options
     * @param list<string>         $known
     *
     * @return array<mixed>
     */
    public static function only(array $options, array $known): array
    {
        if (array_diff(array_keys($options), $known) !== []) {
            throw new \ValueError('Unknown option.');
        }

        return $options;
    }

    /**
     * The spec option `{as}`: whether the exact digits (`text`) are asked for, not the value (`number`, the default).
     *
     * @param array<mixed> $options
     */
    public static function isText(array $options): bool
    {
        return match (self::only($options, [self::AS_OPTION])[self::AS_OPTION] ?? self::AS_NUMBER) {
            self::AS_NUMBER => false,
            self::AS_TEXT => true,
            default => throw new \ValueError('as is number or text.'),
        };
    }
}
