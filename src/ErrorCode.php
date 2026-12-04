<?php

// GENERATED: edit spec/ instead. Run `just codegen` to refresh.

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress;

/**
 * Error code shared by every malagasy-address language port.
 */
enum ErrorCode: string
{
    /** The input is not of the accepted type (for example a string or a non-integer where an integer is expected). */
    case InvalidType = 'INVALID_TYPE';

    /** The input text cannot be read as a value of this module (wrong characters or wrong length). */
    case InvalidFormat = 'INVALID_FORMAT';

    /** The code or name is well formed but matches no region, district, commune or fokontany in the list of divisions. */
    case UnknownPlace = 'UNKNOWN_PLACE';

    /** A latitude or longitude is outside its range, or the point is outside Madagascar. */
    case OutOfRange = 'OUT_OF_RANGE';

    /**
     * A message for the end user of a form, in their language.
     *
     * Example: `ErrorCode::InvalidFormat->describe(MessageLocale::French)` returns a sentence in French.
     */
    public function describe(MessageLocale $locale = MessageLocale::English): string
    {
        $messages = match ($this) {
            self::InvalidType => ['en' => 'This value has the wrong type.', 'fr' => 'Cette valeur n\'a pas le bon type.'],
            self::InvalidFormat => ['en' => 'This value is not written in a format we can read.', 'fr' => "Cette valeur n'est pas \u{00e9}crite dans un format lisible."],
            self::UnknownPlace => ['en' => 'This place is not in the list of Madagascar divisions.', 'fr' => 'Ce lieu ne figure pas dans la liste des divisions de Madagascar.'],
            self::OutOfRange => ['en' => 'This value is outside the allowed range.', 'fr' => "Cette valeur est hors des limites autoris\u{00e9}es."],
        };

        return $messages[$locale->value];
    }
}
