<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places;

/**
 * Where a place is and how big it is: the point the COD-AB gives for it and its area.
 *
 * Example:
 *
 *     $location = Places::locate('MG11');
 *     $location->areaKm2;   // the area of Analamanga in km2
 */
final readonly class PlaceLocation
{
    public function __construct(
        public float $latitude,
        public float $longitude,
        public float $areaKm2,
    ) {}
}
