<?php

// GENERATED: edit spec/ instead. Run `just codegen` to refresh.

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl;

/**
 * Error code shared by every malagasy-intl language port.
 */
enum ErrorCode: string
{
    /** The input is not of the accepted type (for example a string or a non-integer where an integer is expected). */
    case InvalidType = 'INVALID_TYPE';

    /** The input has the right type but lies outside the supported range. */
    case OutOfRange = 'OUT_OF_RANGE';

    /** The input text cannot be read as a value of this module (wrong characters or wrong length). */
    case InvalidFormat = 'INVALID_FORMAT';

    /** The phone number is well formed but its operator code is not assigned to an operator. */
    case UnknownOperator = 'UNKNOWN_OPERATOR';

    /** The value is exact in the text but the port's number type cannot hold it exactly; ask for the exact text instead. */
    case PrecisionLoss = 'PRECISION_LOSS';

    /**
     * A message for the end user of a form, in their language.
     *
     * Example: `ErrorCode::InvalidFormat->describe(MessageLocale::French)` returns a sentence in French.
     */
    public function describe(MessageLocale $locale = MessageLocale::English): string
    {
        $messages = match ($this) {
            self::InvalidType => ['en' => 'This value has the wrong type.', 'fr' => 'Cette valeur n\'a pas le bon type.'],
            self::OutOfRange => ['en' => 'This value is outside the allowed range.', 'fr' => "Cette valeur est hors des limites autoris\u{00e9}es."],
            self::InvalidFormat => ['en' => 'This value is not written in a format we can read.', 'fr' => "Cette valeur n'est pas \u{00e9}crite dans un format lisible."],
            self::UnknownOperator => ['en' => 'This phone number prefix is not assigned to an operator.', 'fr' => "Ce pr\u{00e9}fixe de num\u{00e9}ro n'est attribu\u{00e9} \u{00e0} aucun op\u{00e9}rateur."],
            self::PrecisionLoss => ['en' => 'This number is too large to be kept exactly.', 'fr' => "Ce nombre est trop grand pour \u{00ea}tre conserv\u{00e9} exactement."],
        };

        return $messages[$locale->value];
    }
}
