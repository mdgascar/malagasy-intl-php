<?php

declare(strict_types=1);

use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\Tests\Conformance\SpecOptions;

/**
 * Spec options → PHP enums. Unknown names raise ValueError, which this port reports as
 * INVALID_TYPE (docs/adr/0002).
 */
$grouping = static fn(array $options): ?Grouping => isset($options['grouping'])
    // @phpstan-ignore argument.type
    ? Grouping::from($options['grouping'])
    : null;
$decimal = static fn(array $options): DecimalSeparator => isset($options['decimal'])
    // @phpstan-ignore argument.type
    ? DecimalSeparator::from($options['decimal'])
    : DecimalSeparator::DEFAULT;

/**
 * Spec options `{grouping, decimal, symbolPosition}` → the arguments of `format()`.
 *
 * @return array{Grouping, SymbolPosition, DecimalSeparator}
 */
$layout = static fn(array $options): array => [
    $grouping(SpecOptions::only($options, ['grouping', 'decimal', 'symbolPosition', 'currencyDisplay'])) ?? Grouping::DEFAULT,
    // @phpstan-ignore argument.type
    SymbolPosition::from($options['symbolPosition'] ?? SymbolPosition::DEFAULT->value),
    $decimal($options),
];
/** Spec option `{currencyDisplay}` → `CurrencyDisplay`. */
// @phpstan-ignore argument.type
$currency = static fn(array $options): CurrencyDisplay => CurrencyDisplay::from($options['currencyDisplay'] ?? CurrencyDisplay::Symbol->value);

/**
 * Spec options `{grouping, decimal}` → the arguments of `parse()`. Reading takes no other option.
 *
 * @return array{?Grouping, DecimalSeparator}
 */
$reading = static function (array $options) use ($grouping, $decimal): array {
    $known = SpecOptions::only($options, ['grouping', 'decimal', 'as']);

    return [$grouping($known), $decimal($known)];
};

/** YAML floats (1.5, .nan) go to fromFloat, text to fromText, everything else to fromInt. */
$amount = static fn(mixed $value): Ariary => match (true) {
    is_float($value) => Ariary::fromFloat($value),
    is_string($value) => Ariary::fromText($value),
    // @phpstan-ignore argument.type
    default => Ariary::fromInt($value),
};

/**
 * Arguments arrive untyped from YAML on purpose: wrong types fail with TypeError (INVALID_TYPE).
 */
return [
    'formatAriary' => static fn(mixed $value, array $options = []): string => $amount($value)->format(...[...$layout($options), $currency($options)]),
    'parseAriary' => static function (mixed $text, array $options = []) use ($reading): int|float|string {
        // @phpstan-ignore argument.type
        $amount = Ariary::parse($text, ...$reading($options));

        return SpecOptions::isText(array_intersect_key($options, ['as' => true])) ? $amount->digits : $amount->amount();
    },
    'formatAmountInput' => static function (mixed $text, array $options = []) use ($grouping, $decimal): string {
        $known = SpecOptions::only($options, ['grouping', 'decimal']);

        // @phpstan-ignore argument.type
        return Ariary::formatInput($text, $grouping($known) ?? Grouping::DEFAULT, $decimal($known));
    },
    'spellAriary' => static function (mixed $value, array $options = []) use ($amount): string {
        // @phpstan-ignore argument.type
        $system = isset($options['system']) ? NumberSystem::from($options['system']) : NumberSystem::Standard;

        return is_string($value) ? Ariary::spellText($value, $system) : $amount($value)->spell($system);
    },
    'fmgToAriary' => static function (mixed $francs, array $options = []): int|float|string {
        // @phpstan-ignore argument.type
        $amount = Ariary::fromFmg($francs);

        return SpecOptions::isText($options) ? $amount->digits : $amount->amount();
    },
    'ariaryToFmg' => static function (mixed $value, array $options = []) use ($amount): int|float|string {
        $ariary = $amount($value);

        return SpecOptions::isText($options) ? $ariary->toFmgDigits() : $ariary->toFmg();
    },
    'formatFmg' => static fn(mixed $francs, array $options = []): string => $currency($options) === CurrencyDisplay::Code
        // @phpstan-ignore argument.type
        ? Ariary::formatFmgCode($francs, ...$layout($options))
        // @phpstan-ignore argument.type
        : Ariary::formatFmg($francs, ...$layout($options)),
];
