<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places;

/**
 * A region, district, commune or fokontany, with the places that contain it.
 *
 * Several fokontany share a name, so the code is what tells them apart.
 *
 * Example:
 *
 *     $place = Places::find('MG11102430');
 *     $place->name;                    // 'Ankadinandriana'
 *     $place->level;                   // PlaceLevel::Commune
 *     $place->parents[0]->name;        // 'Analamanga'
 */
final readonly class Place
{
    /**
     * @param list<self> $parents from the region down to the direct parent
     */
    public function __construct(
        public string $code,
        public PlaceLevel $level,
        public string $name,
        public array $parents = [],
    ) {}
}
