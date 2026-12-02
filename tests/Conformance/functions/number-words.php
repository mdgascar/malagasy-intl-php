<?php

declare(strict_types=1);

use Mdgascar\MalagasyIntl\ExactNumber;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;
use Mdgascar\MalagasyIntl\Tests\Conformance\SpecOptions;

/**
 * Arguments arrive untyped from YAML on purpose: wrong types (null, a list) fail with TypeError,
 * which this port reports as INVALID_TYPE (malagasy-intl-spec docs/adr/0002-php-port.md). The spec
 * option `{system}` is the NumberSystem argument; an unknown system fails with ValueError, also
 * INVALID_TYPE.
 */
$system = static fn(array $options): NumberSystem => isset(SpecOptions::only($options, ['system'])['system'])
    // @phpstan-ignore argument.type
    ? NumberSystem::from($options['system'])
    : NumberSystem::Standard;

/** The spec option `{as}` picks the exact digits (`text`) or the value (`number`, the default). */
$asResult = static fn(ExactNumber $number, array $options): int|float|string => SpecOptions::isText($options) ? $number->digits : $number->value();

return [
    // @phpstan-ignore argument.type
    'spell' => static fn(mixed $value, array $options = []): string => NumberWords::spell($value, $system($options)),
    // @phpstan-ignore argument.type
    'spellOrdinal' => static fn(mixed $value, array $options = []): string => NumberWords::spellOrdinal($value, $system($options)),
    'parseOrdinal' => static fn(mixed $text, array $options = []): int|float|string => $asResult(NumberWords::parseOrdinal($text), $options), // @phpstan-ignore argument.type
    // @phpstan-ignore argument.type
    'parseWords' => static fn(mixed $text, array $options = []): int|float|string => $asResult(NumberWords::parse($text), $options),
];
