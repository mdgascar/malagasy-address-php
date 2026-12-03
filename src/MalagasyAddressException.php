<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress;

/**
 * Thrown by malagasy-address when input is rejected. Check `errorCode`: it is the same in every language.
 *
 * Example:
 *
 *     try {
 *         NumberWords::spell(-1);
 *     } catch (MalagasyAddressException $exception) {
 *         $exception->errorCode === ErrorCode::OutOfRange; // true
 *     }
 */
final class MalagasyAddressException extends \InvalidArgumentException
{
    public function __construct(
        public readonly ErrorCode $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }
}
