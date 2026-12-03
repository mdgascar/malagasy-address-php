<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Tests\Support;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;

/**
 * The error code a call throws, so a test states the code and nothing about the message.
 */
final class ThrownErrorCode
{
    /**
     * @param \Closure(): mixed $call
     */
    public static function from(\Closure $call): ?ErrorCode
    {
        try {
            $call();
        } catch (MalagasyAddressException $exception) {
            return $exception->errorCode;
        }

        return null;
    }
}
