<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places\Internal;

use Mdgascar\MalagasyAddress\ErrorCode;
use Mdgascar\MalagasyAddress\MalagasyAddressException;
use Mdgascar\MalagasyAddress\Places\Generated\Divisions;
use Mdgascar\MalagasyAddress\Places\PlaceLevel;

/**
 * Reads the text of a place code: letter case and the spaces around it are free, the shape is not.
 *
 * @internal not part of the public API
 */
final class PlaceCodeReader
{
    private const string NOT_TEXT = 'Expected the place code as a string.';
    private const string TOO_LONG = 'Place codes are at most %d characters.';
    private const string NOT_A_CODE = 'Expected a place code such as ' . Divisions::CODE_PREFIX . '11 or ' . Divisions::CODE_PREFIX . '11102.';
    private const string CODE_SHAPE = '/^' . Divisions::CODE_PREFIX . '[0-9]+$/';

    /**
     * The normalised code, or the error for text that is not the code of any level.
     *
     * Example: `PlaceCodeReader::read(' mg11 ')` returns `'MG11'`.
     */
    public static function read(mixed $input): string|MalagasyAddressException
    {
        if (!\is_string($input)) {
            return new MalagasyAddressException(ErrorCode::InvalidType, self::NOT_TEXT);
        }
        if (\strlen($input) > Divisions::MAX_INPUT_LENGTH) {
            return new MalagasyAddressException(ErrorCode::InvalidFormat, \sprintf(self::TOO_LONG, Divisions::MAX_INPUT_LENGTH));
        }
        $code = strtoupper(trim($input));
        $isCode = preg_match(self::CODE_SHAPE, $code) === 1 && PlaceLevel::fromCodeLength(\strlen($code)) !== null;

        return $isCode ? $code : new MalagasyAddressException(ErrorCode::InvalidFormat, self::NOT_A_CODE);
    }
}
