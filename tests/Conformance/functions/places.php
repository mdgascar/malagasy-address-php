<?php

declare(strict_types=1);

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\Place;
use Mdgascar\MalagasyAddress\Places\PlaceLevel;
use Mdgascar\MalagasyAddress\Places\Places;

/**
 * @return array{code: string, level: string, name: string}
 */
$summary = static fn(Place $place): array => ['code' => $place->code, 'level' => $place->level->value, 'name' => $place->name];

/**
 * @return array{code: string, level: string, name: string, parents: list<array{code: string, level: string, name: string}>}
 */
$withParents = static fn(Place $place): array => [...$summary($place), 'parents' => array_map($summary, $place->parents)];

$levelOf = static fn(?string $level): ?PlaceLevel => $level === null
    ? null
    : (PlaceLevel::tryFrom($level) ?? throw new MalagasyAddressException(ErrorCode::InvalidFormat, 'Unknown level.'));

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
    'searchPlaces' => static fn(mixed $text, mixed $level = null): array => array_map($withParents, Places::search($text, $levelOf($level))), // @phpstan-ignore argument.type
];
