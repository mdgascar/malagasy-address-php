/** address: spec data → lookup tables → PHP files. */
import type { PhpOutput } from "./spec-entries.ts";
import { dataClass, ROOT_NAMESPACE } from "../emit-literals.ts";

type PlaceEntry = readonly [string, string];
type FokontanyOfCommune = readonly string[] | Readonly<Record<string, string>>;

const NUMBER_WIDTH = 3;

interface AddressData {
  readonly codePrefix: string;
  readonly pathSeparator: string;
  readonly limits: {
    readonly maxInputLength: number;
    readonly minSearchLength: number;
    readonly maxSearchResults: number;
  };
  readonly codeLengths: {
    readonly region: number;
    readonly district: number;
    readonly commune: number;
    readonly fokontany: number;
  };
  readonly regions: readonly PlaceEntry[];
  readonly districts: readonly PlaceEntry[];
  readonly communes: readonly PlaceEntry[];
  readonly fokontany: Readonly<Record<string, FokontanyOfCommune>>;
}

const NAMES_BY_CODE_DOC = "array<string, string>";

function namesByCode(entries: readonly PlaceEntry[]): Record<string, string> {
  return Object.fromEntries(entries);
}

function fokontanyEntries(data: AddressData): PlaceEntry[] {
  return Object.entries(data.fokontany).flatMap(([communeCode, names]) =>
    Array.isArray(names)
      ? names.map((name, index): PlaceEntry => [`${communeCode}${String(index + 1).padStart(NUMBER_WIDTH, "0")}`, name])
      : Object.entries(names as Record<string, string>).map(([number, name]): PlaceEntry => [`${communeCode}${number}`, name]),
  );
}

export function emit(data: AddressData, source: string): PhpOutput[] {
  return [
    {
      path: "Places/Generated/Divisions.php",
      source: dataClass(
        `${ROOT_NAMESPACE}\\Places\\Generated`,
        "Divisions",
        [
          { name: "CODE_PREFIX", type: "string", value: data.codePrefix },
          { name: "PATH_SEPARATOR", type: "string", value: data.pathSeparator },
          {
            name: "MAX_INPUT_LENGTH",
            type: "int",
            value: data.limits.maxInputLength,
          },
          {
            name: "MIN_SEARCH_LENGTH",
            type: "int",
            value: data.limits.minSearchLength,
          },
          {
            name: "MAX_SEARCH_RESULTS",
            type: "int",
            value: data.limits.maxSearchResults,
          },
          {
            name: "REGION_CODE_LENGTH",
            type: "int",
            value: data.codeLengths.region,
          },
          {
            name: "DISTRICT_CODE_LENGTH",
            type: "int",
            value: data.codeLengths.district,
          },
          {
            name: "COMMUNE_CODE_LENGTH",
            type: "int",
            value: data.codeLengths.commune,
          },
          {
            name: "FOKONTANY_CODE_LENGTH",
            type: "int",
            value: data.codeLengths.fokontany,
          },
          {
            name: "REGIONS",
            type: "array",
            value: namesByCode(data.regions),
            varDoc: NAMES_BY_CODE_DOC,
          },
          {
            name: "DISTRICTS",
            type: "array",
            value: namesByCode(data.districts),
            varDoc: NAMES_BY_CODE_DOC,
          },
          {
            name: "COMMUNES",
            type: "array",
            value: namesByCode(data.communes),
            varDoc: NAMES_BY_CODE_DOC,
          },
          {
            name: "FOKONTANY",
            type: "array",
            value: namesByCode(fokontanyEntries(data)),
            varDoc: NAMES_BY_CODE_DOC,
          },
        ],
        source,
      ),
    },
  ];
}
