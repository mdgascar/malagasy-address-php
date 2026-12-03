<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\Internal\Outcome;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\Generated\Divisions;
use Mdgascar\MalagasyAddress\Places\Internal\GreatCircle;
use Mdgascar\MalagasyAddress\Places\Internal\NameFolder;
use Mdgascar\MalagasyAddress\Places\Internal\PlaceCodeReader;
use Mdgascar\MalagasyAddress\Places\Internal\SearchMatch;
use Mdgascar\MalagasyAddress\SafeParseResult;

/**
 * The regions, districts, communes and fokontany of Madagascar, from the OCHA COD-AB list.
 *
 * Example:
 *
 *     Places::find('MG11')->name;                // 'Analamanga'
 *     count(Places::list('MG11'));                // the districts of Analamanga
 *     Places::search('Ankadinandriana')[0]->code; // 'MG11102430'
 *     Places::format('MG11102');                  // 'Antananarivo Avaradrano, Analamanga'
 *     Places::locate('MG11')->areaKm2;            // the area of Analamanga in km2
 */
final class Places
{
    private const string UNKNOWN_PLACE = 'No place has the code %s.';
    private const string SEARCH_TOO_SHORT = 'Search for at least %d characters.';
    private const string SEARCH_TOO_LONG = 'Search for at most %d characters.';

    /**
     * Finds a place by its code, with the places that contain it.
     *
     * Example: `Places::find('MG11102')->parents[0]->name` is `'Analamanga'`.
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` or `ErrorCode::UnknownPlace`
     */
    public static function find(string $code): Place
    {
        return Outcome::orThrow(self::lookup($code));
    }

    /**
     * Like `find()`, but returns `null` instead of throwing.
     *
     * Example: `Places::tryFind('MG99')` returns `null`.
     */
    public static function tryFind(mixed $code): ?Place
    {
        return self::safeFind($code)->data;
    }

    /**
     * Like `find()`, but never throws: returns the place or the reason it was rejected.
     *
     * Example: `Places::safeFind('MG99')->error?->errorCode` is `ErrorCode::UnknownPlace`.
     *
     * @return SafeParseResult<Place>
     */
    public static function safeFind(mixed $code): SafeParseResult
    {
        return Outcome::toResult(self::lookup($code));
    }

    /**
     * The places directly below a place, or the regions when no code is given. A fokontany has none.
     *
     * Example: `Places::list()[0]->name` is the name of the first region.
     *
     * @return list<Place>
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` or `ErrorCode::UnknownPlace`
     */
    public static function list(?string $parentCode = null): array
    {
        if ($parentCode === null) {
            return self::placesOf(PlaceLevel::Region, '');
        }
        $parent = self::find($parentCode);
        $level = $parent->level->child();

        return $level === null ? [] : self::placesOf($level, $parent->code);
    }

    /**
     * The places whose name contains the text, ignoring case, accents and punctuation, best match
     * first: the exact name, then names starting with the text, then words, then the rest. At most
     * `MAX_SEARCH_RESULTS` of them; nothing found is an empty list.
     *
     * `level` keeps one level and `within` (a place code) keeps the places below it. A place is not
     * below itself.
     *
     * Example: `Places::search('avaradrano', PlaceLevel::District)[0]->code` is `'MG11102'`.
     *
     * @return list<Place>
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` for a text that is too short or too long,
     *                                  or a badly written `within` code; `ErrorCode::UnknownPlace` for a
     *                                  `within` code that is not in the list
     */
    public static function search(string $text, ?PlaceLevel $level = null, ?string $within = null): array
    {
        $folded = NameFolder::fold($text);
        $error = self::searchTextError($text, $folded);
        if ($error !== null) {
            throw $error;
        }
        $below = $within === null ? '' : self::find($within)->code;
        $matches = [];
        foreach ($level === null ? PlaceLevel::cases() : [$level] as $searched) {
            array_push($matches, ...self::matchesIn($searched, $folded, $below));
        }
        usort($matches, SearchMatch::byRelevance(...));

        return array_map(
            fn(SearchMatch $match): Place => self::build($match->code, $match->level),
            \array_slice($matches, 0, Divisions::MAX_SEARCH_RESULTS),
        );
    }

    /**
     * The name of a place and of each place that contains it, up to the region, in one line.
     *
     * Example: `Places::format('MG11102')` is `'Antananarivo Avaradrano, Analamanga'`.
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` or `ErrorCode::UnknownPlace`
     */
    public static function format(string $code): string
    {
        $place = self::find($code);
        $parentNames = array_map(static fn(Place $parent): string => $parent->name, array_reverse($place->parents));

        return implode(Divisions::PATH_SEPARATOR, [$place->name, ...$parentNames]);
    }

    /**
     * The point (latitude and longitude, 5 decimals) and the area in km2 of a place.
     *
     * Example: `Places::locate('MG11')->areaKm2` is the area of Analamanga in km2.
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` or `ErrorCode::UnknownPlace`
     */
    public static function locate(string $code): PlaceLocation
    {
        return self::locationOf(self::find($code)->code);
    }

    /**
     * The distance in km between the points of two places, over the Earth, rounded to metres. The
     * same place is `0.0`.
     *
     * Example: `Places::distance('MG11', 'MG12')` is the km between the two regions.
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` or `ErrorCode::UnknownPlace` for either code
     */
    public static function distance(string $codeA, string $codeB): float
    {
        $from = self::locate($codeA);
        $to = self::locate($codeB);

        return GreatCircle::round(GreatCircle::distanceKm([$from->latitude, $from->longitude], [$to->latitude, $to->longitude]));
    }

    /**
     * The place of a level whose point is nearest to a point in Madagascar. It answers "nearest
     * point", not "contains": near a boundary the place that contains the point can be another.
     * A tie goes to the lower code.
     *
     * Example: `Places::nearest(-18.9, 47.52, PlaceLevel::Region)->name` is `'Analamanga'`.
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidType` for a latitude or longitude that is not finite,
     *                                  `ErrorCode::OutOfRange` for a point out of range or outside Madagascar
     */
    public static function nearest(float $latitude, float $longitude, PlaceLevel $level): Place
    {
        $error = GreatCircle::pointError($latitude, $longitude);
        if ($error !== null) {
            throw $error;
        }

        return self::build(self::nearestCode([$latitude, $longitude], $level), $level);
    }

    private static function locationOf(string $code): PlaceLocation
    {
        [$latitude, $longitude, $areaKm2] = Divisions::POINTS[$code];

        return new PlaceLocation($latitude, $longitude, $areaKm2);
    }

    /**
     * @param array{float, float} $point
     */
    private static function nearestCode(array $point, PlaceLevel $level): string
    {
        $nearest = '';
        $shortest = INF;
        foreach (array_keys($level->names()) as $code) {
            $location = self::locationOf($code);
            $distance = GreatCircle::distanceKm($point, [$location->latitude, $location->longitude]);
            if ($distance < $shortest) {
                $nearest = $code;
                $shortest = $distance;
            }
        }

        return $nearest;
    }

    private static function lookup(mixed $input): Place|MalagasyAddressException
    {
        $code = PlaceCodeReader::read($input);
        if ($code instanceof MalagasyAddressException) {
            return $code;
        }

        $level = self::levelOfExisting($code);

        return $level === null ? new MalagasyAddressException(ErrorCode::UnknownPlace, \sprintf(self::UNKNOWN_PLACE, $code)) : self::build($code, $level);
    }

    private static function levelOfExisting(string $code): ?PlaceLevel
    {
        $level = PlaceLevel::fromCodeLength(\strlen($code));

        return $level !== null && isset($level->names()[$code]) ? $level : null;
    }

    private static function build(string $code, PlaceLevel $level): Place
    {
        $parents = [];
        foreach (PlaceLevel::cases() as $ancestorLevel) {
            if ($ancestorLevel->codeLength() < $level->codeLength()) {
                $parents[] = self::build(substr($code, 0, $ancestorLevel->codeLength()), $ancestorLevel);
            }
        }

        return new Place($code, $level, $level->names()[$code], $parents);
    }

    /**
     * @return list<Place>
     */
    private static function placesOf(PlaceLevel $level, string $parentCode): array
    {
        $levelByCode = [];
        foreach (array_keys($level->names()) as $code) {
            if (str_starts_with($code, $parentCode)) {
                $levelByCode[$code] = $level;
            }
        }

        return self::buildAll($levelByCode);
    }

    /**
     * @param array<string, PlaceLevel> $levelByCode
     *
     * @return list<Place>
     */
    private static function buildAll(array $levelByCode): array
    {
        $places = [];
        foreach ($levelByCode as $code => $level) {
            $places[] = self::build($code, $level);
        }

        return $places;
    }

    /**
     * @return list<SearchMatch>
     */
    private static function matchesIn(PlaceLevel $level, string $foldedText, string $within): array
    {
        $matches = [];
        foreach ($level->names() as $code => $name) {
            $match = self::isBelow($code, $within) ? SearchMatch::forName($code, $level, NameFolder::fold($name), $foldedText) : null;
            if ($match !== null) {
                $matches[] = $match;
            }
        }

        return $matches;
    }

    private static function isBelow(string $code, string $within): bool
    {
        return str_starts_with($code, $within) && \strlen($code) > \strlen($within);
    }

    private static function searchTextError(string $text, string $folded): ?MalagasyAddressException
    {
        if (mb_strlen($text) > Divisions::MAX_INPUT_LENGTH) {
            return new MalagasyAddressException(ErrorCode::InvalidFormat, \sprintf(self::SEARCH_TOO_LONG, Divisions::MAX_INPUT_LENGTH));
        }

        return mb_strlen($folded) < Divisions::MIN_SEARCH_LENGTH ? new MalagasyAddressException(ErrorCode::InvalidFormat, \sprintf(self::SEARCH_TOO_SHORT, Divisions::MIN_SEARCH_LENGTH)) : null;
    }
}
