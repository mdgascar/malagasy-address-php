<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Internal;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\SafeParseResult;

/**
 * Turns what a reader returns, a value or a `MalagasyAddressException`, into the throwing and the
 * `safe…()` forms, so every reader decides once and the three forms stay the same.
 *
 * @internal not part of the public API
 */
final class Outcome
{
    /**
     * The value, or the error thrown.
     *
     * Example: `Outcome::orThrow(new MalagasyAddressException(ErrorCode::InvalidFormat, 'No'))` throws.
     *
     * @template T of object
     *
     * @param T|MalagasyAddressException $outcome
     *
     * @return T
     *
     * @throws MalagasyAddressException when the outcome is an error
     */
    public static function orThrow(object $outcome): object
    {
        if ($outcome instanceof MalagasyAddressException) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * The value as a success, or the error as a failure.
     *
     * Example: `Outcome::toResult(new MalagasyAddressException(ErrorCode::InvalidFormat, 'No'))->success` is `false`.
     *
     * @template T of object
     *
     * @param T|MalagasyAddressException $outcome
     *
     * @return SafeParseResult<T>
     */
    public static function toResult(object $outcome): SafeParseResult
    {
        return $outcome instanceof MalagasyAddressException ? SafeParseResult::failure($outcome) : SafeParseResult::success($outcome);
    }
}
