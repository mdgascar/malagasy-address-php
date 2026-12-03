<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places\Internal;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\PlaceLevel;

/**
 * The options of a search, read once: the levels to look at and the code the places must be below.
 *
 * @internal not part of the public API
 */
final readonly class SearchOptions
{
    private const string LEVEL = 'level';
    private const string WITHIN = 'within';
    private const string UNKNOWN_OPTION = 'Expected only the options level and within.';
    private const string UNKNOWN_LEVEL = 'Expected a level: region, district, commune or fokontany.';

    /**
     * @param list<PlaceLevel> $levels
     * @param mixed            $within the code as given, read later because it must also exist
     */
    private function __construct(
        public array $levels,
        public mixed $within,
    ) {}

    /**
     * The options, or the error for an option or a level that does not exist.
     *
     * Example: `SearchOptions::read(['level' => 'commune'])` keeps only the commune level.
     *
     * @param array<array-key, mixed> $options
     */
    public static function read(array $options): self|MalagasyAddressException
    {
        if (array_diff(array_keys($options), [self::LEVEL, self::WITHIN]) !== []) {
            return new MalagasyAddressException(ErrorCode::InvalidFormat, self::UNKNOWN_OPTION);
        }
        $levels = self::levelsOf($options[self::LEVEL] ?? null);

        return $levels === null
            ? new MalagasyAddressException(ErrorCode::InvalidFormat, self::UNKNOWN_LEVEL)
            : new self($levels, $options[self::WITHIN] ?? null);
    }

    /**
     * @return list<PlaceLevel>|null null when the level does not exist
     */
    private static function levelsOf(mixed $level): ?array
    {
        if ($level === null) {
            return PlaceLevel::cases();
        }
        $known = $level instanceof PlaceLevel ? $level : (\is_string($level) ? PlaceLevel::tryFrom($level) : null);

        return $known === null ? null : [$known];
    }
}
