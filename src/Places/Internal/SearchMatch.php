<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places\Internal;

use Mdgascar\MalagasyAddress\Places\PlaceLevel;

/**
 * A place found by a search, with what it needs to be ranked.
 *
 * @internal not part of the public API
 */
final readonly class SearchMatch
{
    private const string WORD_SEPARATOR = ' ';
    private const int EXACT = 0;
    private const int START = 1;
    private const int WORD_START = 2;
    private const int INSIDE = 3;

    private function __construct(
        public string $code,
        public PlaceLevel $level,
        private int $rank,
        private int $length,
    ) {}

    /**
     * The match of a folded name against a folded text, or `null` when the name does not contain it.
     *
     * Example: `SearchMatch::forName('MG11', PlaceLevel::Region, 'analamanga', 'analamanga')` is an exact match.
     */
    public static function forName(string $code, PlaceLevel $level, string $foldedName, string $foldedText): ?self
    {
        $rank = self::rankOf($foldedName, $foldedText);

        return $rank === null ? null : new self($code, $level, $rank, mb_strlen($foldedName));
    }

    /**
     * Orders matches: best rank first, then the shorter name, then the lower code.
     *
     * Example: `usort($matches, SearchMatch::byRelevance(...))`.
     */
    public static function byRelevance(self $left, self $right): int
    {
        return [$left->rank, $left->length, $left->code] <=> [$right->rank, $right->length, $right->code];
    }

    private static function rankOf(string $name, string $text): ?int
    {
        return match (true) {
            $name === $text => self::EXACT,
            str_starts_with($name, $text) => self::START,
            str_contains(self::WORD_SEPARATOR . $name, self::WORD_SEPARATOR . $text) => self::WORD_START,
            str_contains($name, $text) => self::INSIDE,
            default => null,
        };
    }
}
