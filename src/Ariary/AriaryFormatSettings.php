<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Ariary;

use Mdgascar\MalagasyIntl\ErrorCode;
use Mdgascar\MalagasyIntl\MalagasyIntlException;
use Mdgascar\MalagasyIntl\SafeParseResult;

/**
 * How an app writes and reads Ariary amounts, set once and used everywhere (a framework config, a service).
 *
 * Writing follows the configured grouping, symbol position, decimal separator and currency
 * display (symbol `Ar` or ISO code `MGA`). Reading accepts every Malagasy separator (space or
 * dot) unless the app writes English-style amounts (`Grouping::Comma`), in
 * which case it reads exactly that convention.
 */
final readonly class AriaryFormatSettings
{
    public function __construct(
        public Grouping $grouping = Grouping::DEFAULT,
        public SymbolPosition $symbolPosition = SymbolPosition::DEFAULT,
        public DecimalSeparator $decimal = DecimalSeparator::DEFAULT,
        public CurrencyDisplay $currencyDisplay = CurrencyDisplay::Symbol,
    ) {
        if ($grouping->value === $decimal->value) {
            throw new MalagasyIntlException(ErrorCode::InvalidType, \sprintf('Grouping and decimal cannot both be "%s".', $grouping->value));
        }
    }

    /**
     * Example: with the default config, `format(Ariary::fromInt(1500))` returns `1 500 Ar`.
     */
    public function format(Ariary $amount): string
    {
        return $amount->format($this->grouping, $this->symbolPosition, $this->decimal, $this->currencyDisplay);
    }

    /**
     * Turns form or JSON input into an amount: an `Ariary`, a non-negative int or float, or
     * text such as `'Ar 1 500,50'` read with the configured convention.
     *
     * @throws MalagasyIntlException with the core error code, or `ErrorCode::InvalidType` for
     *                                any other type
     */
    public function parse(mixed $value): Ariary
    {
        return match (true) {
            $value instanceof Ariary => $value,
            \is_int($value) => Ariary::fromInt($value),
            \is_float($value) => Ariary::fromFloat($value),
            \is_string($value) => Ariary::parse($value, $this->groupingForReading(), $this->decimal),
            default => throw new MalagasyIntlException(
                ErrorCode::InvalidType,
                \sprintf('An Ariary amount must be an Ariary, int, float or string, got %s.', get_debug_type($value)),
            ),
        };
    }

    /**
     * Like `parse()`, but returns `null` instead of throwing.
     */
    public function tryParse(mixed $value): ?Ariary
    {
        return SafeParseResult::attempt(fn(): Ariary => $this->parse($value))->data;
    }

    /**
     * The text of an amount field as the user types it, grouped with these separators.
     *
     * Example: `(new AriaryFormatSettings())->formatInput('Ar 1500,')` returns `"1\u{00A0}500,"`.
     */
    public function formatInput(string $text): string
    {
        return Ariary::formatInput($text, $this->grouping, $this->decimal);
    }

    private function groupingForReading(): ?Grouping
    {
        return \in_array($this->grouping, [Grouping::Comma, Grouping::None], true) ? $this->grouping : null;
    }
}
