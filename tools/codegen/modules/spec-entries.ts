/** The output of a module emitter. */

/** One generated PHP file, relative to src/. */
export interface PhpOutput {
  readonly path: string;
  readonly source: string;
}
