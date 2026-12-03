# malagasy-address-php

The regions, districts, communes and fokontany of Madagascar for PHP: find a place by its code,
list what is below it, search by name. Zero dependencies, PHP 8.3+.

[![CI](https://github.com/mdgascar/malagasy-address-php/actions/workflows/ci.yml/badge.svg)](https://github.com/mdgascar/malagasy-address-php/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/mdgascar/malagasy-address)](https://packagist.org/packages/mdgascar/malagasy-address)

Implements spec 0.1.0.

Data and test vectors come from [malagasy-address-spec](https://github.com/mdgascar/malagasy-address-spec),
included as a git submodule at `spec/`. The JavaScript port is
[malagasy-address-js](https://github.com/mdgascar/malagasy-address-js).

```sh
composer require mdgascar/malagasy-address
```

```php
use Mdgascar\MalagasyAddress\Places\PlaceLevel;
use Mdgascar\MalagasyAddress\Places\Places;

Places::find('MG11102430')->name;                 // 'Ankadinandriana' (a commune)
Places::find('MG11102430')->parents[0]->name;     // 'Analamanga' (its region)
Places::list('MG11');                             // the districts of Analamanga
Places::search('avaradrano', ['level' => PlaceLevel::District])[0]->code; // 'MG11102'
Places::search('ambohi', ['within' => 'MG11102'])[0]->name; // a place below that district
Places::format('MG11102'); // 'Antananarivo Avaradrano, Analamanga'
Places::tryFind('MG99');                          // null
```

`find` has two forms that never throw: `tryFind()` returns the place or `null`, `safeFind()` a
`SafeParseResult`. Errors throw `Mdgascar\MalagasyAddress\MalagasyAddressException`; check
`$exception->errorCode` (`ErrorCode::UnknownPlace`, `ErrorCode::InvalidFormat`, …), the same code
in every language.

Rules, sources and recorded decisions:
[places](https://github.com/mdgascar/malagasy-address-spec/blob/dev/modules/places/README.md).

## Data and licence

The code is MIT. The place data comes from the OCHA COD-AB for Madagascar (CC BY-IGO): see
[`NOTICE`](NOTICE).

## Requirements

PHP 8.3, 8.4 or 8.5, with no extension beyond the defaults and no dependencies. For Laravel and
Symfony see [malagasy-address-laravel](https://github.com/mdgascar/malagasy-address-laravel) and
[malagasy-address-symfony](https://github.com/mdgascar/malagasy-address-symfony).

## Contributing

Data or vector changes go to
[malagasy-address-spec](https://github.com/mdgascar/malagasy-address-spec) first. Code changes: see
[CONTRIBUTING.md](.github/CONTRIBUTING.md).

## License

[MIT](LICENSE)
