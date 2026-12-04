<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyAddress\Places\Internal;

/**
 * Writes a name so that searching ignores case, accents and punctuation.
 *
 * @internal not part of the public API
 */
final class NameFolder
{
    private const array ACCENTED_TO_PLAIN = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ÿ' => 'y',
        'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Á' => 'A', 'Ã' => 'A',
        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'Ó' => 'O', 'Ô' => 'O', 'Ö' => 'O', 'Õ' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'Ç' => 'C', 'Ñ' => 'N',
    ];
    private const string PUNCTUATION = '/[-\'’.\/()\s]+/u';
    private const string WORD_SEPARATOR = ' ';

    /**
     * The name in lower case without accents, with punctuation read as one space.
     *
     * Example: `NameFolder::fold("Ambohimanga-Rova")` returns `'ambohimanga rova'`.
     */
    public static function fold(string $name): string
    {
        $plain = mb_strtolower(strtr($name, self::ACCENTED_TO_PLAIN));

        return trim((string) preg_replace(self::PUNCTUATION, self::WORD_SEPARATOR, $plain));
    }
}
