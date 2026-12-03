<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places\Internal;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\Generated\Divisions;

/**
 * Distances over the Earth and the checks on a point given by a caller.
 *
 * @internal not part of the public API
 */
final class GreatCircle
{
    private const float HALF_TURN_DEGREES = 180.0;
    private const float MAX_LATITUDE = 90.0;
    private const float HALF = 2.0;
    private const int SQUARE = 2;
    private const string NOT_FINITE = 'Expected the latitude and the longitude as finite numbers.';
    private const string OUT_OF_RANGE = 'Latitude is from -90 to 90 and longitude from -180 to 180.';
    private const string OUTSIDE_MADAGASCAR = 'The point is outside Madagascar (latitude %d to %d, longitude %d to %d).';

    /**
     * The distance in km over a sphere of the Earth's mean radius, not rounded.
     *
     * Example: `GreatCircle::distanceKm(-18.9, 47.5, -18.9, 47.5)` returns `0.0`.
     *
     * @param array{float, float} $from latitude and longitude
     * @param array{float, float} $to   latitude and longitude
     */
    public static function distanceKm(array $from, array $to): float
    {
        $fromLatitude = deg2rad($from[0]);
        $toLatitude = deg2rad($to[0]);
        $halfLatitude = ($toLatitude - $fromLatitude) / self::HALF;
        $halfLongitude = deg2rad($to[1] - $from[1]) / self::HALF;
        $chord = sin($halfLatitude) ** self::SQUARE + cos($fromLatitude) * cos($toLatitude) * sin($halfLongitude) ** self::SQUARE;

        return self::HALF * Divisions::EARTH_RADIUS_KM * atan2(sqrt($chord), sqrt(1 - $chord));
    }

    /**
     * A distance rounded to the number of decimals the spec gives.
     *
     * Example: `GreatCircle::round(1.23456)` returns `1.235`.
     */
    public static function round(float $distanceKm): float
    {
        return round($distanceKm, Divisions::DISTANCE_DECIMALS);
    }

    /**
     * The error for a point that is not a finite pair, is out of range or is outside Madagascar, or `null`.
     *
     * Example: `GreatCircle::pointError(48.85, 2.35)` returns an `OutOfRange` error.
     */
    public static function pointError(float $latitude, float $longitude): ?MalagasyAddressException
    {
        if (!is_finite($latitude) || !is_finite($longitude)) {
            return new MalagasyAddressException(ErrorCode::InvalidType, self::NOT_FINITE);
        }
        if (abs($latitude) > self::MAX_LATITUDE || abs($longitude) > self::HALF_TURN_DEGREES) {
            return new MalagasyAddressException(ErrorCode::OutOfRange, self::OUT_OF_RANGE);
        }

        return self::isInsideMadagascar($latitude, $longitude)
            ? null
            : new MalagasyAddressException(ErrorCode::OutOfRange, \sprintf(self::OUTSIDE_MADAGASCAR, Divisions::MIN_LATITUDE, Divisions::MAX_LATITUDE, Divisions::MIN_LONGITUDE, Divisions::MAX_LONGITUDE));
    }

    private static function isInsideMadagascar(float $latitude, float $longitude): bool
    {
        return $latitude >= Divisions::MIN_LATITUDE
            && $latitude <= Divisions::MAX_LATITUDE
            && $longitude >= Divisions::MIN_LONGITUDE
            && $longitude <= Divisions::MAX_LONGITUDE;
    }
}
