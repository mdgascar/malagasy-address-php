<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress;

/**
 * Outcome of a `safe…()` call (`safeParse()`, `safeSpell()`, `safeFromInt()`…): either the value
 * in `data`, or the rejection in `error` with its `errorCode`. Never throws. Same shape as `SafeParseResult` in malagasy-address-js.
 *
 * Example:
 *
 *     $result = PhoneNumber::safeParse('031 12 345 67');
 *     $result->success;           // false
 *     $result->error?->errorCode; // ErrorCode::UnknownOperator
 *
 * @template-covariant T
 */
final readonly class SafeParseResult
{
    /**
     * @param T|null $data
     */
    private function __construct(
        public bool $success,
        public mixed $data,
        public ?MalagasyAddressException $error,
    ) {}

    /**
     * @internal built by the `safeParse()` methods
     *
     * @template V
     *
     * @param V $data
     *
     * @return self<V>
     */
    public static function success(mixed $data): self
    {
        return new self(true, $data, null);
    }

    /**
     * @internal built by the `safeParse()` methods
     *
     * @return self<never>
     */
    public static function failure(MalagasyAddressException $error): self
    {
        /** @var self<never> $failure */
        $failure = new self(false, null, $error);

        return $failure;
    }
}
