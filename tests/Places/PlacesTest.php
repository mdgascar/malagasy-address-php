<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Tests\Address;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\Places\Generated\Divisions;
use Mdgascar\MalagasyAddress\Places\PlaceLevel;
use Mdgascar\MalagasyAddress\Places\Places;
use Mdgascar\MalagasyAddress\Tests\Support\ThrownErrorCode;
use PHPUnit\Framework\TestCase;

final class PlacesTest extends TestCase
{
    private const string REGION_CODE = 'MG11';
    private const string REGION_NAME = 'Analamanga';
    private const string DISTRICT_CODE = 'MG11102';
    private const string COMMUNE_CODE = 'MG11102430';
    private const string COMMUNE_NAME = 'Ankadinandriana';
    private const string FOKONTANY_CODE = 'MG11102430001';
    private const string UNKNOWN_REGION_CODE = 'MG99';
    private const string NOT_A_CODE = 'xyz';
    private const string COMMUNE_NAME_WITH_ACCENT = 'ÀNKADINANDRIANÀ';
    private const string DISTRICT_NAME_WITH_HYPHEN = 'antananarivo-avaradrano';
    private const string FIRST_ARRONDISSEMENT = '1er Arrondissement';
    private const string COMMON_FOKONTANY_NAME = 'Tanambao';
    private const string NO_MATCH = 'zzzz';
    private const string ONE_LETTER = 'a';
    private const int REGION_COUNT = 24;
    private const int DISTRICTS_IN_ANALAMANGA = 13;
    private const int NOT_TEXT = 11102;
    private const string DISTRICT_NAME = 'Antananarivo Avaradrano';
    private const string EXACT_TEXT = 'tsiroanomandidy';
    private const string EXACT_NAME = 'Tsiroanomandidy';
    private const string RANKED_TEXT = 'avaradrano';
    private const string RANKED_WORD_START_NAME = 'Antananarivo Avaradrano';
    private const string RANKED_INSIDE_NAME = 'Manjakavaradrano';
    private const string ANOTHER_REGION_CODE = 'MG12';
    private const int COMMUNE_PARENT_COUNT = 2;
    private const float LATITUDE_IN_ANALAMANGA = -18.9;
    private const float LONGITUDE_IN_ANALAMANGA = 47.52;
    private const float LATITUDE_OF_PARIS = 48.85;
    private const float LONGITUDE_OF_PARIS = 2.35;
    private const float LATITUDE_TOO_HIGH = 91.0;
    private const float LONGITUDE_TOO_HIGH = 181.0;

    public function testFindReturnsThePlaceWithItsParentsFromTheRegionDown(): void
    {
        $place = Places::find(self::FOKONTANY_CODE);

        self::assertSame(PlaceLevel::Fokontany, $place->level);
        self::assertSame([self::REGION_CODE, self::DISTRICT_CODE, self::COMMUNE_CODE], array_map(static fn($parent): string => $parent->code, $place->parents));
        self::assertSame(self::REGION_NAME, $place->parents[0]->name);
    }

    public function testFindReadsTheCodeInAnyCaseWithSpacesAround(): void
    {
        self::assertSame(self::DISTRICT_CODE, Places::find(' mg11102 ')->code);
    }

    public function testFindRejectsAnUnknownCodeAndAMalformedOne(): void
    {
        self::assertSame(ErrorCode::UnknownPlace, ThrownErrorCode::from(static fn(): mixed => Places::find(self::UNKNOWN_REGION_CODE)));
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::find(self::NOT_A_CODE)));
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::find(str_repeat('M', Divisions::MAX_INPUT_LENGTH + 1))));
    }

    public function testTryFindReturnsNullInsteadOfThrowing(): void
    {
        self::assertSame(self::REGION_NAME, Places::tryFind(self::REGION_CODE)?->name);
        self::assertNull(Places::tryFind(self::UNKNOWN_REGION_CODE));
        self::assertNull(Places::tryFind(self::NOT_TEXT));
    }

    public function testSafeFindReportsTheReason(): void
    {
        self::assertTrue(Places::safeFind(self::REGION_CODE)->success);
        self::assertSame(ErrorCode::UnknownPlace, Places::safeFind(self::UNKNOWN_REGION_CODE)->error?->errorCode);
        self::assertSame(ErrorCode::InvalidType, Places::safeFind(self::NOT_TEXT)->error?->errorCode);
    }

    public function testListWithoutAParentReturnsEveryRegion(): void
    {
        self::assertCount(self::REGION_COUNT, Places::list());
    }

    public function testListReturnsTheDirectChildrenOfAPlace(): void
    {
        $districts = Places::list(self::REGION_CODE);

        self::assertCount(self::DISTRICTS_IN_ANALAMANGA, $districts);
        self::assertSame(self::DISTRICT_CODE, $districts[0]->code);
        self::assertSame(PlaceLevel::District, $districts[0]->level);
    }

    public function testAFokontanyHasNoChildren(): void
    {
        self::assertSame([], Places::list(self::FOKONTANY_CODE));
    }

    public function testListRejectsAnUnknownParent(): void
    {
        self::assertSame(ErrorCode::UnknownPlace, ThrownErrorCode::from(static fn(): mixed => Places::list(self::UNKNOWN_REGION_CODE)));
    }

    public function testSearchIgnoresCaseAccentsAndPunctuation(): void
    {
        foreach ([self::COMMUNE_NAME_WITH_ACCENT, strtoupper(self::COMMUNE_NAME)] as $text) {
            self::assertContains(self::COMMUNE_CODE, array_map(static fn($place): string => $place->code, Places::search($text)), $text);
        }
        self::assertSame(self::DISTRICT_CODE, Places::search(self::DISTRICT_NAME_WITH_HYPHEN)[0]->code);
    }

    public function testSearchCanBeLimitedToOneLevel(): void
    {
        $communes = Places::search(self::COMMUNE_NAME, PlaceLevel::Commune);

        foreach ($communes as $commune) {
            self::assertSame(PlaceLevel::Commune, $commune->level);
        }
        self::assertSame(PlaceLevel::District, Places::search(self::FIRST_ARRONDISSEMENT, PlaceLevel::District)[0]->level);
    }

    public function testSearchRanksTheExactNameBeforeTheNamesThatStartWithIt(): void
    {
        $names = self::namesOf(Places::search(self::EXACT_TEXT));

        self::assertSame(self::EXACT_NAME, $names[0]);
        foreach (\array_slice($names, 1) as $name) {
            self::assertStringStartsWith(self::EXACT_NAME, $name);
        }
    }

    public function testSearchRanksTheStartOfAWordBeforeAMatchInTheMiddle(): void
    {
        $names = self::namesOf(Places::search(self::RANKED_TEXT));

        self::assertLessThan(array_search(self::RANKED_INSIDE_NAME, $names, true), array_search(self::RANKED_WORD_START_NAME, $names, true));
    }

    public function testSearchPutsTheShorterNameFirstInsideARank(): void
    {
        $lengths = array_map(mb_strlen(...), self::namesOf(Places::search(self::EXACT_TEXT)));
        $sorted = $lengths;
        sort($sorted);

        self::assertSame($sorted, $lengths);
    }

    public function testSearchPutsTheLowerCodeFirstWhenNamesAreEquallyGood(): void
    {
        $codes = [];
        foreach (Places::search(self::COMMUNE_NAME) as $place) {
            if ($place->name === self::COMMUNE_NAME) {
                $codes[] = $place->code;
            }
        }
        $sorted = $codes;
        sort($sorted, SORT_STRING);

        self::assertSame($sorted, $codes);
    }

    public function testSearchKeepsTheBestMatchesWhenItCapsTheResults(): void
    {
        $places = Places::search(self::COMMON_FOKONTANY_NAME);

        self::assertCount(Divisions::MAX_SEARCH_RESULTS, $places);
        self::assertSame([self::COMMON_FOKONTANY_NAME], array_values(array_unique(self::namesOf($places))));
    }

    public function testSearchKeepsOnlyThePlacesBelowACode(): void
    {
        $found = Places::search(self::COMMUNE_NAME, within: self::DISTRICT_CODE);

        self::assertSame([self::COMMUNE_CODE, self::FOKONTANY_CODE], array_map(static fn($place): string => $place->code, $found));
        self::assertEquals($found, Places::search(self::COMMUNE_NAME, within: ' ' . strtolower(self::DISTRICT_CODE) . ' '));
    }

    public function testSearchFindsNothingWhenAPlaceIsNotBelowTheCode(): void
    {
        self::assertSame([], Places::search(self::REGION_NAME, within: self::REGION_CODE));
        self::assertSame([], Places::search(self::REGION_NAME, within: self::DISTRICT_CODE));
        self::assertSame([], Places::search(self::REGION_NAME, PlaceLevel::Region, self::DISTRICT_CODE));
    }

    public function testSearchWithNoMatchReturnsAnEmptyList(): void
    {
        self::assertSame([], Places::search(self::NO_MATCH));
    }

    public function testSearchRejectsATextThatIsTooShortOrTooLong(): void
    {
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::search(self::ONE_LETTER)));
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::search(str_repeat(self::ONE_LETTER, Divisions::MAX_INPUT_LENGTH + 1))));
    }

    public function testSearchRejectsABadWithinCode(): void
    {
        $search = static fn(string $within): ?ErrorCode => ThrownErrorCode::from(static fn(): mixed => Places::search(self::COMMUNE_NAME, within: $within));

        self::assertSame(ErrorCode::InvalidFormat, $search(self::NOT_A_CODE));
        self::assertSame(ErrorCode::UnknownPlace, $search(self::UNKNOWN_REGION_CODE));
    }

    public function testFormatWritesTheNameThenEachParentUpToTheRegion(): void
    {
        self::assertSame(self::REGION_NAME, Places::format(self::REGION_CODE));
        self::assertSame(self::COMMUNE_NAME . ', ' . self::DISTRICT_NAME . ', ' . self::REGION_NAME, Places::format(self::COMMUNE_CODE));
        self::assertSame(self::DISTRICT_NAME . ', ' . self::REGION_NAME, Places::format(strtolower(self::DISTRICT_CODE)));
    }

    public function testFormatRejectsAnUnknownCodeAndAMalformedOne(): void
    {
        self::assertSame(ErrorCode::UnknownPlace, ThrownErrorCode::from(static fn(): mixed => Places::format(self::UNKNOWN_REGION_CODE)));
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::format(self::NOT_A_CODE)));
    }

    /**
     * @param list<\Mdgascar\MalagasyAddress\Places\Place> $places
     *
     * @return list<string>
     */
    private static function namesOf(array $places): array
    {
        return array_map(static fn($place): string => $place->name, $places);
    }

    public function testNoLevelHasTheCodeLengthOfAnotherThing(): void
    {
        self::assertNull(PlaceLevel::fromCodeLength(0));
        self::assertNull(PlaceLevel::Fokontany->child());
        self::assertSame(PlaceLevel::District, PlaceLevel::Region->child());
    }

    public function testLocateGivesThePointAndTheAreaOfAPlaceInAnyCase(): void
    {
        $location = Places::locate(' ' . strtolower(self::REGION_CODE) . ' ');

        self::assertGreaterThan(0.0, $location->areaKm2);
        self::assertSame(Places::locate(self::REGION_CODE)->latitude, $location->latitude);
    }

    public function testLocateRejectsAnUnknownCodeAndAMalformedOne(): void
    {
        self::assertSame(ErrorCode::UnknownPlace, ThrownErrorCode::from(static fn(): mixed => Places::locate(self::UNKNOWN_REGION_CODE)));
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::locate(self::NOT_A_CODE)));
    }

    public function testTheDistanceOfAPlaceToItselfIsZeroAndOfTwoPlacesIsTheSameBothWays(): void
    {
        self::assertSame(0.0, Places::distance(self::DISTRICT_CODE, self::DISTRICT_CODE));
        self::assertGreaterThan(0.0, Places::distance(self::REGION_CODE, self::ANOTHER_REGION_CODE));
        self::assertSame(Places::distance(self::REGION_CODE, self::ANOTHER_REGION_CODE), Places::distance(self::ANOTHER_REGION_CODE, self::REGION_CODE));
    }

    public function testDistanceChecksBothCodes(): void
    {
        self::assertSame(ErrorCode::InvalidFormat, ThrownErrorCode::from(static fn(): mixed => Places::distance(self::NOT_A_CODE, self::REGION_CODE)));
        self::assertSame(ErrorCode::UnknownPlace, ThrownErrorCode::from(static fn(): mixed => Places::distance(self::REGION_CODE, self::UNKNOWN_REGION_CODE)));
    }

    public function testNearestFindsAPlaceOfTheLevelWithItsParents(): void
    {
        $place = Places::nearest(self::LATITUDE_IN_ANALAMANGA, self::LONGITUDE_IN_ANALAMANGA, PlaceLevel::Commune);

        self::assertSame(PlaceLevel::Commune, $place->level);
        self::assertCount(self::COMMUNE_PARENT_COUNT, $place->parents);
    }

    public function testThePointOfAPlaceIsNearestToThatPlace(): void
    {
        $location = Places::locate(self::COMMUNE_CODE);

        self::assertSame(self::COMMUNE_CODE, Places::nearest($location->latitude, $location->longitude, PlaceLevel::Commune)->code);
    }

    public function testNearestRejectsAPointThatIsNotFiniteOutOfRangeOrOutsideMadagascar(): void
    {
        self::assertSame(ErrorCode::InvalidType, ThrownErrorCode::from(static fn(): mixed => Places::nearest(NAN, self::LONGITUDE_IN_ANALAMANGA, PlaceLevel::Region)));
        self::assertSame(ErrorCode::InvalidType, ThrownErrorCode::from(static fn(): mixed => Places::nearest(self::LATITUDE_IN_ANALAMANGA, INF, PlaceLevel::Region)));
        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from(static fn(): mixed => Places::nearest(self::LATITUDE_TOO_HIGH, self::LONGITUDE_IN_ANALAMANGA, PlaceLevel::Region)));
        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from(static fn(): mixed => Places::nearest(self::LATITUDE_IN_ANALAMANGA, self::LONGITUDE_TOO_HIGH, PlaceLevel::Region)));
        self::assertSame(ErrorCode::OutOfRange, ThrownErrorCode::from(static fn(): mixed => Places::nearest(self::LATITUDE_OF_PARIS, self::LONGITUDE_OF_PARIS, PlaceLevel::Region)));
    }
}
