/** Picks the emitter for a spec module; modules without one get a generic data constant. */
import type { PhpOutput } from "./spec-entries.ts";
import * as places from "./places.ts";
import { dataClass, pascalCase, ROOT_NAMESPACE } from "../emit-literals.ts";

const EMITTERS: Readonly<
  Record<string, (data: never, source: string) => PhpOutput[]>
> = {
  places: places.emit,
};

/** The class name of a module without its own emitter. */
const FALLBACK_CLASS_NAME = "SpecData";

export function moduleFiles(
  module: string,
  data: unknown,
  specVersion: string,
): PhpOutput[] {
  const source = `spec/modules/${module}/data.yaml (spec ${specVersion})`;
  const emit = EMITTERS[module];
  if (emit !== undefined) return emit(data as never, source);
  const pascal = pascalCase(module);
  return [
    {
      path: `${pascal}/Generated/${FALLBACK_CLASS_NAME}.php`,
      source: dataClass(
        `${ROOT_NAMESPACE}\\${pascal}\\Generated`,
        FALLBACK_CLASS_NAME,
        [{ name: "DATA", type: "array", value: data, varDoc: "array<mixed>" }],
        source,
      ),
    },
  ];
}
