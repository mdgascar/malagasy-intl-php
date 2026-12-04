<p align="center"><img src="https://raw.githubusercontent.com/mdgascar/.github/main/profile/assets/mark.png" alt="md.gascar" width="72"></p>

# malagasy-intl-php

[![CI](https://github.com/mdgascar/malagasy-intl-php/actions/workflows/ci.yml/badge.svg)](https://github.com/mdgascar/malagasy-intl-php/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/mdgascar/malagasy-intl)](https://packagist.org/packages/mdgascar/malagasy-intl)

Malagasy number words, Madagascar phone numbers, Ariary amounts and dates for PHP. Zero dependencies, PHP 8.3+.

Implements spec 0.16.0.

**Docs and live playground (run PHP in your browser):** [mdgascar.github.io/malagasy-docs](https://mdgascar.github.io/malagasy-docs/docs/installation/using-composer/)

Data and test vectors come from [malagasy-intl-spec](https://github.com/mdgascar/malagasy-intl-spec),
included as a git submodule at `spec/`. The JavaScript port is
[malagasy-intl-js](https://github.com/mdgascar/malagasy-intl-js).

```sh
composer require mdgascar/malagasy-intl
```

`NumberWords::spell()` takes an int, a float or decimal text, and keeps each as it is:
`spell(2.5)` reads `roa faingo dimy`. Declare `declare(strict_types=1);` in the files that call
the library anyway: other methods take an `int`, and without it PHP quietly turns a float such
as `2.5` into `2` before the library sees it.

```php
use Mdgascar\MalagasyIntl\NumberWords\NumberSystem;
use Mdgascar\MalagasyIntl\NumberWords\NumberWords;

NumberWords::spell(21);   // 'iraika amby roapolo'
NumberWords::spell(2026); // 'enina amby roapolo sy roa arivo'
NumberWords::spell(3.5);  // 'telo faingo dimy'

NumberWords::spellOrdinal(1); // 'voalohany'
NumberWords::spellOrdinal(3); // 'fahatelo'

NumberWords::parse('roa arivo')->value(); // 2000

// The traditional system names every power of ten (spec words rule 12).
NumberWords::spell(30_000_000, NumberSystem::Traditional); // 'telo safatsiroa'
```

```php
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;

$phone = PhoneNumber::parse('034 12 345 67');
$phone->e164;                                     // '+261341234567'
$phone->operator->displayName();                  // 'Yas Madagascar'
$phone->type;                                     // PhoneLineType::Mobile
$phone->format(PhoneNumberFormat::International); // '+261 34 12 345 67'

PhoneNumber::tryParse('031 12 345 67'); // null
PhoneNumber::safeParse('031 12 345 67')->error?->errorCode; // ErrorCode::UnknownOperator
PhoneNumber::isValid($userInput);       // bool, never throws
PhoneNumber::parse('020 22 421 19')->area?->name; // 'Antananarivo' (fixed line)
PhoneNumber::parse('+261 (0)34 12 345 67');           // the same number: a (0) after +261 is ignored
PhoneNumber::parse(341234567);                       // the same number: a whole number is its digits
```

```php
use Mdgascar\MalagasyIntl\Ariary\Ariary;
use Mdgascar\MalagasyIntl\Ariary\CurrencyDisplay;
use Mdgascar\MalagasyIntl\Ariary\DecimalSeparator;
use Mdgascar\MalagasyIntl\Ariary\Grouping;
use Mdgascar\MalagasyIntl\Ariary\SymbolPosition;

Ariary::fromInt(1500)->format();              // '1 500 Ar' (no-break spaces, never a comma)
Ariary::fromFloat(1500.5)->format();          // '1 500,5 Ar' (decimal comma)
Ariary::fromInt(1500)->format(Grouping::Dot); // '1.500 Ar'
Ariary::fromInt(1500)->format(currency: CurrencyDisplay::Code); // '1 500 MGA'
Ariary::fromInt(1500)->format(position: SymbolPosition::Before); // 'Ar 1 500'
Ariary::fromInt(-1500)->format();             // '-1 500 Ar' (minus sign before the digits)
Ariary::parse('1.500 Ar')->amount();          // 1500
Ariary::parse('1 500,50 Ar')->amount();       // 1500.5
Ariary::parse('1 500,50 Ar')->digits;         // '1500.5' (exact text)
Ariary::parse('1,500.50', Grouping::Comma, DecimalSeparator::Dot)->amount(); // 1500.5 (opt-in)
Ariary::parse('1.5', Grouping::None, DecimalSeparator::Dot)->amount(); // 1.5 (strict: digits and one decimal mark)
Ariary::safeParse('1.5')->error?->errorCode;  // ErrorCode::InvalidFormat
Ariary::fromInt(1500)->spell();               // 'dimanjato sy arivo ariary'
Ariary::fromFmg(7501)->amount();              // 1500.2
Ariary::fromFloat(0.07)->toFmg();             // 0.35 (exact)
```

Every method that can fail when writing also has a safe form, named like the parsers:
`try…()` returns the value or `null`, `safe…()` a `SafeParseResult`. Use them for values you do
not control, such as database rows: `NumberWords::trySpell($row['total'])`,
`Ariary::tryFromText($row['amount'])?->format()`, `MalagasyDate::tryFromString($row['date'])`.

Nothing is ever rounded: `amount()` throws `ErrorCode::PrecisionLoss` when an int or float
cannot hold every digit; `digits` always has them.

```php

```

```php
use Mdgascar\MalagasyIntl\DateTime\DateStyle;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDate;
use Mdgascar\MalagasyIntl\DateTime\MalagasyDateTime;
use Mdgascar\MalagasyIntl\DateTime\MalagasyTime;

MalagasyDate::fromString('2026-11-23')->format();                // '23 Novambra 2026'
MalagasyDate::fromString('2026-11-23')->format(DateStyle::Full); // 'Alatsinainy 23 Novambra 2026'
MalagasyDate::fromDateTime(new DateTimeImmutable())->format(DateStyle::Numeric);
MalagasyDate::parse('23 Novambra 2026')->month;                  // 11
MalagasyTime::fromString('14:30')->spell();                      // "amin'ny roa ora sy telopolo minitra tolakandro"
MalagasyDate::fromString('2026-11-23T22:30:00Z')->format();  // '24 Novambra 2026' (a time zone: read in Madagascar time, UTC+3)
MalagasyTime::fromString('9h30')->spell();                         // "amin'ny sivy ora sy telopolo minitra maraina" (also '14:30:45': seconds are dropped)
MalagasyDateTime::fromString('2026-11-23T14:30')->spell();       // "23 Novambra 2026 amin'ny roa ora sy telopolo minitra tolakandro"
MalagasyDate::monthName(6);                                      // 'Jona'
```

Set your choices once and call plain writers everywhere:

```php
use Mdgascar\MalagasyIntl\Malagasy;
use Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumberFormat;

$mg = new Malagasy(phoneFormat: PhoneNumberFormat::International);
$mg->words(21);              // 'iraika amby roapolo'
$mg->money(1500);            // '1 500 Ar'
$mg->phone('0341234567');    // '+261 34 12 345 67'
$mg->date('2026-11-23');     // '23 Novambra 2026'
```

The constructor takes `system`, `ariary` (an `AriaryFormatSettings`), `phoneFormat` and `dateStyle`;
each is typed, so there is no unknown option to mistype.

Errors throw `Mdgascar\MalagasyIntl\MalagasyIntlException`; check `$exception->errorCode`
(`ErrorCode::OutOfRange`, …), which is the same code in every malagasy-intl language.

Rules, sources and recorded disagreements:
[words](https://github.com/mdgascar/malagasy-intl-spec/blob/dev/modules/number-words/README.md),
[phone](https://github.com/mdgascar/malagasy-intl-spec/blob/dev/modules/phone-number/README.md),
[ariary](https://github.com/mdgascar/malagasy-intl-spec/blob/dev/modules/ariary/README.md),
[date](https://github.com/mdgascar/malagasy-intl-spec/blob/dev/modules/date-time/README.md).

## Requirements

PHP 8.3, 8.4 or 8.5, with no extension beyond the defaults and no dependencies. Any framework or
plain PHP; for Laravel and Symfony see
[malagasy-intl-laravel](https://github.com/mdgascar/malagasy-intl-laravel) and
[malagasy-intl-symfony](https://github.com/mdgascar/malagasy-intl-symfony). Full list:
[Supported versions](https://mdgascar.github.io/malagasy-docs/docs/supported-versions/).

## Contributing

Data or vector changes go to [malagasy-intl-spec](https://github.com/mdgascar/malagasy-intl-spec)
first. Code changes: see [CONTRIBUTING.md](.github/CONTRIBUTING.md).

## License

[MIT](LICENSE)
