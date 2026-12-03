<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places;

use Mdgascar\MalagasyAddress\Places\Generated\Divisions;

/**
 * The four levels of the administrative divisions of Madagascar, from the largest to the smallest.
 *
 * Example: `Places::find('MG11')->level === PlaceLevel::Region`
 */
enum PlaceLevel: string
{
    case Region = 'region';
    case District = 'district';
    case Commune = 'commune';
    case Fokontany = 'fokontany';

    /**
     * The level whose codes have this length, or `null` when no level has it.
     *
     * Example: `PlaceLevel::fromCodeLength(7)` returns `PlaceLevel::District`.
     */
    public static function fromCodeLength(int $length): ?self
    {
        foreach (self::cases() as $level) {
            if ($level->codeLength() === $length) {
                return $level;
            }
        }

        return null;
    }

    /**
     * How many characters the code of a place of this level has.
     *
     * Example: `PlaceLevel::Region->codeLength()` returns `4`.
     */
    public function codeLength(): int
    {
        return match ($this) {
            self::Region => Divisions::REGION_CODE_LENGTH,
            self::District => Divisions::DISTRICT_CODE_LENGTH,
            self::Commune => Divisions::COMMUNE_CODE_LENGTH,
            self::Fokontany => Divisions::FOKONTANY_CODE_LENGTH,
        };
    }

    /**
     * The level directly below, or `null` for a fokontany.
     *
     * Example: `PlaceLevel::Region->child()` returns `PlaceLevel::District`.
     */
    public function child(): ?self
    {
        return match ($this) {
            self::Region => self::District,
            self::District => self::Commune,
            self::Commune => self::Fokontany,
            self::Fokontany => null,
        };
    }

    /**
     * Every place of this level: its name, by code.
     *
     * Example: `PlaceLevel::Region->names()['MG11']` is `'Analamanga'`.
     *
     * @return array<string, string>
     */
    public function names(): array
    {
        return match ($this) {
            self::Region => Divisions::REGIONS,
            self::District => Divisions::DISTRICTS,
            self::Commune => Divisions::COMMUNES,
            self::Fokontany => Divisions::FOKONTANY,
        };
    }
}
