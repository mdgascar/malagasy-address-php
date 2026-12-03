<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\Internal\Outcome;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\Generated\Divisions;
use Mdgascar\MalagasyAddress\Places\Internal\NameFolder;
use Mdgascar\MalagasyAddress\Places\Internal\PlaceCodeReader;
use Mdgascar\MalagasyAddress\SafeParseResult;

/**
 * The regions, districts, communes and fokontany of Madagascar, from the OCHA COD-AB list.
 *
 * Example:
 *
 *     Places::find('MG11')->name;                // 'Analamanga'
 *     count(Places::list('MG11'));                // the districts of Analamanga
 *     Places::search('Ankadinandriana')[0]->code; // 'MG11102430'
 */
final class Places
{
    private const string NOT_TEXT = 'Expected a string.';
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
     * The places whose name contains the text, ignoring case, accents and punctuation, in code
     * order and at most `MAX_SEARCH_RESULTS` of them. Nothing found is an empty list.
     *
     * Example: `Places::search('avaradrano', PlaceLevel::District)[0]->code` is `'MG11102'`.
     *
     * @return list<Place>
     *
     * @throws MalagasyAddressException with `ErrorCode::InvalidFormat` for a text that is too short or too long
     */
    public static function search(string $text, ?PlaceLevel $level = null): array
    {
        $folded = NameFolder::fold($text);
        $error = self::searchTextError($text, $folded);
        if ($error !== null) {
            throw $error;
        }
        $levelByCode = [];
        $searchedLevels = $level === null ? PlaceLevel::cases() : [$level];
        foreach ($searchedLevels as $searched) {
            foreach (self::codesContaining($searched, $folded) as $code) {
                $levelByCode[$code] = $searched;
            }
        }
        ksort($levelByCode, SORT_STRING);

        return self::buildAll(\array_slice($levelByCode, 0, Divisions::MAX_SEARCH_RESULTS, true));
    }

    /**
     * Like `list()`, but never throws: returns the places or the reason it was rejected.
     *
     * Example: `Places::safeList('MG99')->error?->errorCode` is `ErrorCode::UnknownPlace`.
     *
     * @return SafeParseResult<list<Place>>
     */
    public static function safeList(mixed $parentCode = null): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): array => self::list(\is_string($parentCode) || $parentCode === null ? $parentCode : throw new MalagasyAddressException(ErrorCode::InvalidType, self::NOT_TEXT)));
    }

    /**
     * Like `list()`, but returns `null` instead of throwing.
     *
     * Example: `Places::tryList('MG99')` returns `null`.
     *
     * @return list<Place>|null
     */
    public static function tryList(mixed $parentCode = null): ?array
    {
        return self::safeList($parentCode)->data;
    }

    /**
     * Like `search()`, but never throws: returns the places or the reason it was rejected.
     *
     * Example: `Places::safeSearch('a')->error?->errorCode` is `ErrorCode::InvalidFormat`.
     *
     * @return SafeParseResult<list<Place>>
     */
    public static function safeSearch(mixed $text, ?PlaceLevel $level = null): SafeParseResult
    {
        return SafeParseResult::attempt(static fn(): array => self::search(\is_string($text) ? $text : throw new MalagasyAddressException(ErrorCode::InvalidType, self::NOT_TEXT), $level));
    }

    /**
     * Like `search()`, but returns `null` instead of throwing.
     *
     * Example: `Places::trySearch('a')` returns `null`.
     *
     * @return list<Place>|null
     */
    public static function trySearch(mixed $text, ?PlaceLevel $level = null): ?array
    {
        return self::safeSearch($text, $level)->data;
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
     * @return list<string>
     */
    private static function codesContaining(PlaceLevel $level, string $foldedText): array
    {
        $codes = [];
        foreach ($level->names() as $code => $name) {
            if (str_contains(NameFolder::fold($name), $foldedText)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    private static function searchTextError(string $text, string $folded): ?MalagasyAddressException
    {
        if (\strlen($text) > Divisions::MAX_INPUT_LENGTH) {
            return new MalagasyAddressException(ErrorCode::InvalidFormat, \sprintf(self::SEARCH_TOO_LONG, Divisions::MAX_INPUT_LENGTH));
        }

        return \strlen($folded) < Divisions::MIN_SEARCH_LENGTH ? new MalagasyAddressException(ErrorCode::InvalidFormat, \sprintf(self::SEARCH_TOO_SHORT, Divisions::MIN_SEARCH_LENGTH)) : null;
    }
}
