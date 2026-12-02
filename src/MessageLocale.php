<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl;

/**
 * Languages of the messages meant for end users.
 *
 * Example: `ErrorCode::InvalidFormat->describe(MessageLocale::French)`.
 */
enum MessageLocale: string
{
    case English = 'en';
    case French = 'fr';
}
