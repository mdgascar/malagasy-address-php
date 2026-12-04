<?php

declare(strict_types=1);

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\Place;
use Mdgascar\MalagasyAddress\Places\PlaceLevel;
use Mdgascar\MalagasyAddress\Places\PlaceLocation;
use Mdgascar\MalagasyAddress\Places\Places;

/**
 * @return array{code: string, level: string, name: string}
 */
$summary = static fn(Place $place): array => ['code' => $place->code, 'level' => $place->level->value, 'name' => $place->name];

/**
 * @return array{code: string, level: string, name: string, parents: list<array{code: string, level: string, name: string}>}
 */
$withParents = static fn(Place $place): array => [...$summary($place), 'parents' => array_map($summary, $place->parents)];

$levelOf = static fn(mixed $level): ?PlaceLevel => $level === null
    ? null
    : (is_string($level) ? PlaceLevel::tryFrom($level) : null) ?? throw new MalagasyAddressException(ErrorCode::InvalidFormat, 'Unknown level.');

/**
 * The spec options of searchPlaces as PHP arguments. PHP has no unknown option or level to reject
 * by type, so the vectors that expect INVALID_FORMAT for them are answered here.
 *
 * @param array<array-key, mixed> $options
 *
 * @return list<Place>
 */
$search = static function (string $text, array $options) use ($levelOf): array {
    if (array_diff(array_keys($options), ['level', 'within']) !== []) {
        throw new MalagasyAddressException(ErrorCode::InvalidFormat, 'Unknown option.');
    }
    $within = $options['within'] ?? null;

    return Places::search($text, $levelOf($options['level'] ?? null), $within); // @phpstan-ignore argument.type
};

/**
 * @return array{latitude: float, longitude: float, areaKm2: float}
 */
$location = static fn(PlaceLocation $location): array => ['latitude' => $location->latitude, 'longitude' => $location->longitude, 'areaKm2' => $location->areaKm2];

/**
 * Arguments arrive untyped from YAML on purpose: wrong types fail with TypeError, which this
 * port reports as INVALID_TYPE (docs/adr/0002).
 */
return [
    // @phpstan-ignore argument.type
    'findPlace' => static fn(mixed $code): array => $withParents(Places::find($code)),
    // @phpstan-ignore argument.type
    'listPlaces' => static fn(mixed $parentCode): array => array_map($summary, Places::list($parentCode)),
    // @phpstan-ignore argument.type
    'searchPlaces' => static fn(mixed $text, array $options = []): array => array_map($withParents, $search($text, $options)),
    // @phpstan-ignore argument.type
    'formatPlace' => static fn(mixed $code): string => Places::format($code),
    // @phpstan-ignore argument.type
    'locatePlace' => static fn(mixed $code): array => $location(Places::locate($code)),
    'distanceBetween' => static fn(string $codeA, string $codeB): float => Places::distance($codeA, $codeB),
    'nearestPlace' => static fn(float $latitude, float $longitude, mixed $level): array => $withParents(
        Places::nearest($latitude, $longitude, PlaceLevel::tryFrom(is_string($level) ? $level : throw new TypeError('The level is text.')) ?? throw new MalagasyAddressException(ErrorCode::InvalidFormat, 'Unknown level.')),
    ),
];
