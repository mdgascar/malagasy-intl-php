# Changelog

`mdgascar/malagasy-intl` (formerly `mdgascar/mdg-utils`) uses the same version number as the `@mdgascar/*` JavaScript
packages: the same version means the same behaviour. Merging `dev` into `main` tags the
version in the first heading below and creates the GitHub release; Packagist picks up the tag.
What changed in the behaviour itself is in the
[spec changelog](https://mdgascar.github.io/malagasy-intl-docs/docs/changelog/).

## 0.17.0

Implements spec 0.16.0: no cleanup code needed before calling the library. Inputs that were
`INVALID_FORMAT` or `INVALID_TYPE` now work:

| Call                                                                                     | Before           | Now                                                               |
| ---------------------------------------------------------------------------------------- | ---------------- | ----------------------------------------------------------------- |
| `MalagasyTime::fromString('14:30:45')`                                                   | `INVALID_FORMAT` | the time to the minute (seconds dropped)                          |
| `MalagasyTime::fromString('9h30')`, `'14h'`                                              | `INVALID_FORMAT` | 9:30, 14:00                                                       |
| `MalagasyDate::fromString('2026-1-5')`                                                   | `INVALID_FORMAT` | 5 January 2026                                                    |
| `MalagasyDate::fromString('2026-11-23 14:30:45')`                                        | `INVALID_FORMAT` | 23 November 2026 (the time is ignored)                            |
| `MalagasyDateTime::fromString('2026-11-23T14:30:45')`                                    | `INVALID_FORMAT` | seconds dropped                                                   |
| `MalagasyDate::parse('23-11-2026')`, `'23.11.2026'`                                      | `INVALID_FORMAT` | 23 November 2026                                                  |
| `PhoneNumber::parse('+261 (0)34 12 345 67')`                                             | `INVALID_FORMAT` | the number                                                        |
| `MalagasyTime::fromString('14:30Z')`, `MalagasyDate::fromString('2026-11-23T22:30:00Z')` | `INVALID_FORMAT` | read as an instant in Madagascar time (UTC+3): 17:30, 24 November |
| `PhoneNumber::parse(341234567)`                                                          | `INVALID_TYPE`   | the number (its digits)                                           |

**Breaking:** `MalagasyTime::spell()` and `MalagasyDateTime::spell()` say `ora` (hour) after the hour,
and `MalagasyTime::parse()` reads only the new spelling.

| Time  | Before                                       | Now                                              |
| ----- | -------------------------------------------- | ------------------------------------------------ |
| 14:30 | `amin'ny roa sy telopolo minitra tolakandro` | `amin'ny roa ora sy telopolo minitra tolakandro` |
| 14:00 | `amin'ny roa tolakandro`                     | `amin'ny roa ora tolakandro`                     |

Seconds are dropped, never rounded. Text with a time zone (`Z`, `+03:00`, `-05:00`) is an
instant, read in Madagascar time: UTC+3 all year, with no daylight saving, so the day can
change (`2026-11-23T22:30:00Z` is 24 November, 01:30). `PhoneNumber::parse()` now takes
`int|string`.

Also new in 0.17.0:

| Call                                                                          | Before                    | Now                                                                                                                                                   |
| ----------------------------------------------------------------------------- | ------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| `MalagasyDate::fromMilliseconds(1764000000000)` (and Time, DateTime)          | not available             | Unix milliseconds read in Madagascar time (2001 to 2200)                                                                                              |
| `MalagasyDate::fromString(' 2026-11-23 ')`, `NumberWords::spell(' 1 ')`       | `INVALID_FORMAT`          | spaces around the text are ignored                                                                                                                    |
| `NumberWords::parseOrdinal('fahatelo')`                                       | not available             | `3` (with `safeParseOrdinal` and `tryParseOrdinal`)                                                                                                   |
| `MalagasyDateTime::parse("23 Novambra 2026 amin'ny roa ora tolakandro")`      | not available             | the date and the time (with `safeParse` and `tryParse`)                                                                                               |
| `Ariary::formatInput('1500,')`, `PhoneNumber::formatInput('0341')`            | not available             | text grouped while the user types                                                                                                                     |
| `ErrorCode::InvalidFormat->describe(MessageLocale::French)`                   | not available             | a message for the end user                                                                                                                            |
| `(new Malagasy(phoneFormat: PhoneNumberFormat::International))->phone($text)` | not available             | every writer with the app's settings built in: `words`, `ordinal`, `money`, `phone`, `date`, `time`, `dateTime`, `phoneInput`, `amountInput`, `error` |
| `new AriaryFormatSettings(...)->parse($value)` and `->format($amount)`        | in each framework adapter | one settings class in the core, shared by Laravel and Symfony                                                                                         |
| `AllowedSign::Any->accepts($amount)`                                          | in each framework adapter | one enum in the core                                                                                                                                  |
| `ReadableText::Date->isReadable($value)`                                      | in each framework adapter | one enum for the kinds of text the adapters validate: `Words`, `Ordinal`, `Date`, `Time`, `DateTime`                                                  |

## 0.16.0

Implements spec 0.15.0. **Breaking:** amounts are written with the symbol after them by default.

| Call                                                              | Before           | Now         |
| ----------------------------------------------------------------- | ---------------- | ----------- |
| `Ariary::fromInt(1500)->format()`                                 | `Ar 1 500`       | `1 500 Ar`  |
| `Ariary::fromInt(1500)->format(position: SymbolPosition::Before)` | `Ar 1 500`       | `Ar 1 500`  |
| `Ariary::fromInt(-1500)->format()`                                | `OUT_OF_RANGE`   | `-1 500 Ar` |
| `Ariary::parse('-1 500 Ar')->amount()`                            | `INVALID_FORMAT` | `-1500`     |

Negative amounts take the minus sign right before the digits; `spell()`, `toFmg()` and
`fromFmg()` stay from 0 (`OUT_OF_RANGE`). New `SymbolPosition::DEFAULT` (`After`).

New safe forms of every method that can fail when writing, named like the parsers: `safe…()`
returns a `SafeParseResult`, `try…()` returns the value or `null`. `NumberWords::safeSpell()`,
`trySpell()`, `safeSpellOrdinal()`, `trySpellOrdinal()`; `Ariary::tryFromInt()`,
`tryFromText()`, `tryFromFloat()`, `tryFromFmg()`, `tryFormatFmg()`, `tryFormatFmgCode()`,
`trySpellText()`; `MalagasyDate::tryFromString()`, `tryFromParts()`, `tryFromDateTime()`,
`tryMonthName()`, `tryWeekdayName()`; `MalagasyTime` and `MalagasyDateTime` `tryFrom…()`; each
with its `safe…()` twin. `SafeParseResult` now holds any value, not only objects.

## 0.15.0

Implements spec 0.14.0. New `Grouping::None`: no thousand separator.
`Ariary::fromFloat(1500.5)->format(Grouping::None)` returns `Ar 1500,5`, and
`Ariary::parse('1.5', Grouping::None, DecimalSeparator::Dot)` reads `1.5` while `1 500` is
`INVALID_FORMAT`. The defaults do not change.

## 0.14.0

Implements spec 0.13.0. **Breaking:** `MalagasyTime::spell()` and `MalagasyDateTime::spell()`
count every minute with `minitra`, and the parts of the day change at night.
`MalagasyTime::parse()` reads only this spelling.

| Time  | Before                                  | Now                                                    |
| ----- | --------------------------------------- | ------------------------------------------------------ |
| 14:30 | `amin'ny roa sy sasany tolakandro`      | `amin'ny roa sy telopolo minitra tolakandro`           |
| 07:15 | `amin'ny fito sy fahefany maraina`      | `amin'ny fito sy dimy ambin'ny folo minitra maraina`   |
| 17:45 | `amin'ny enina latsaka fahefany hariva` | `amin'ny dimy sy dimy amby efapolo minitra tolakandro` |
| 02:00 | `amin'ny roa maraina`                   | `amin'ny roa alina`                                    |
| 20:00 | `amin'ny valo hariva`                   | `amin'ny valo alina`                                   |

## 0.13.0

Implements spec 0.12.0. **Breaking: renamed** so each name says what it does. No behaviour
changes.

| Before                        | Now                                   |
| ----------------------------- | ------------------------------------- |
| Composer `mdgascar/mdg-utils` | `mdgascar/malagasy-intl`              |
| namespace `Mdgascar\MdgUtils` | `Mdgascar\MalagasyIntl`               |
| `Mdgascar\MdgUtils\Words\…`   | `Mdgascar\MalagasyIntl\NumberWords\…` |
| `Mdgascar\MdgUtils\Phone\…`   | `Mdgascar\MalagasyIntl\PhoneNumber\…` |
| `Mdgascar\MdgUtils\Date\…`    | `Mdgascar\MalagasyIntl\DateTime\…`    |
| `MdgUtilsException`           | `MalagasyIntlException`               |
| `Spec::VERSION`               | `SpecVersion::VERSION`                |

Class, method and enum names inside the modules stay the same (`NumberWords::spell`,
`PhoneNumber::parse`, `Ariary::fromInt`, `MalagasyDate::format`). To upgrade, run
`composer remove mdgascar/mdg-utils && composer require mdgascar/malagasy-intl`, then replace
the namespaces in your `use` lines.

## 0.12.0

Implements spec 0.11.0.

- **Breaking:** `ErrorCode::Ambiguous` is gone. `NumberWords::parse()` reads up to 15 digits
  before and after `faingo` and throws `ErrorCode::OutOfRange` above. `MalagasyDate::parse()`
  without a style tries the styles in order: `5 Mey 12` is 5 May of year 12.
- `Date\MalagasyDateTime` writes a date and a time: `MalagasyDateTime::fromString('2026-11-23T14:30')->spell()`
  returns `23 Novambra 2026 amin'ny roa sy sasany tolakandro`.

## 0.11.0

Implements spec 0.10.0.

- `Date\MalagasyTime` says the time of day in Malagasy: `MalagasyTime::fromString('14:30')->spell()`
  returns `amin'ny roa sy sasany tolakandro`. `parse()` / `safeParse()` / `tryParse()` read it
  back; `fromParts()` and `fromDateTime()` build one.
- `Ariary\CurrencyDisplay`: `->format(currency: CurrencyDisplay::Code)` writes `MGA 1 500`, and
  `Ariary::formatFmgCode()` writes `MGF 7 500`.

## 0.10.0

Implements spec 0.9.0.

- **Breaking:** `Ariary` keeps the exact decimal `digits` of the amount, so nothing ever rounds.
  The `amount` property is now the `amount()` method, which throws `ErrorCode::PrecisionLoss`
  when an int or float cannot hold every digit (before: `ErrorCode::OutOfRange`, or a silently
  rounded float). `toFmg()` throws the same way; `toFmgDigits()` gives the exact text.
  `Ariary::fromText()`, `fromFmg()` and `formatFmg()` take decimal text. Reading takes up to 329
  characters, so every formatted amount reads back.
- **Breaking (spec):** a count before a group word is one phrase joined by `amby`:
  `NumberWords::spell(201_000_000)` is `iraika amby roanjato tapitrisa` (it shared its words with
  200 000 001).
- `NumberWords::spellOrdinal()` (`fahatelo`), and `NumberWords::parse()` / `safeParse()` /
  `tryParse()`, which read words back into an `ExactNumber` (`value()`, `digits`).
  `ErrorCode::Ambiguous` for the rare words two numbers share.
- `PhoneNumber` reads `036` (Yas) and fixed lines (`020`, `022`), with `type`
  (`PhoneLineType`) and `area` (`PhoneArea`, the town of a geographic number, or `null`).
  `Operator::Gulfsat` is new.
- `MalagasyDate::parse()` / `safeParse()` / `tryParse()` read every style back.

## 0.9.0

Implements spec 0.8.0.

- **Breaking:** the API uses the domain's words. `NumberWords::spell(int|float|string)` replaces
  `fromInt()`, `fromFloat()` and the unreleased `fromString()`; `Ariary->spell()` replaces
  `->toWords()`, and `Ariary::spellText()` reads exact decimal text. A float passed to `spell()`
  stays a float (`spell(2.5)` is `roa faingo dimy`), so the `fromInt(2.5)` truncation trap is gone.

- `NumberWords::spell('2000000000000000.9')` and `Ariary::spellText()` read plain
  decimal text exactly, where a float has already lost digits. Text that is not digits with an
  optional `.decimals`, or longer than 100 characters, is `ErrorCode::InvalidFormat`.
- In `NumberSystem::Traditional`, a number of 10¹⁹ or more (text only) is written in the
  standard system.

## 0.8.0

Implements spec 0.7.0.

- `Words\NumberSystem` (`Standard`, `Traditional`): `NumberWords::fromInt($n, NumberSystem::Traditional)`,
  `NumberWords::fromFloat()` and `Ariary::toWords()` take it and name every power of ten
  (`30 000 000` → `telo safatsiroa`). `Standard` stays the default; its output is unchanged.

## 0.7.0

First release on Packagist. Implements spec 0.6.0. PHP 8.3+, zero dependencies.

- `Words\NumberWords`: `fromInt()` and `fromFloat()` spell numbers of any size in Malagasy,
  decimals read with `faingo`.
- `Phone\PhoneNumber`: `parse()`, `tryParse()`, `safeParse()` and `isValid()` for
  Madagascar mobile numbers, with the operator (Orange, Airtel, Yas, Blueline) and E.164,
  national and international formats.
- `Ariary\Ariary`: `fromInt()`, `fromFloat()`, `parse()`, `tryParse()`, `safeParse()`,
  Ariary formatting with space or dot grouping, and exact FMG conversion with `fromFmg()`
  and `formatFmg()`.
- `Date\MalagasyDate`: Malagasy month and weekday names and the short, medium, long, full
  and numeric date styles.
- Errors throw `MdgUtilsException` with an `ErrorCode`; `safeParse()` returns a
  `SafeParseResult` instead of throwing.
