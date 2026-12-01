<?php

namespace App\Enum;

/**
 * Dimension physique d'une unité de mesure.
 * Les conversions ne sont autorisées qu'au sein d'une même dimension.
 */
enum DimensionUnite: string
{
    case MASSE = 'masse';
    case VOLUME = 'volume';
    case UNITE = 'unite';

    public function uniteDeBase(): Unite
    {
        return match ($this) {
            self::MASSE => Unite::G,
            self::VOLUME => Unite::ML,
            self::UNITE => Unite::PIECE,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::MASSE => 'Masse',
            self::VOLUME => 'Volume',
            self::UNITE => 'Unité',
        };
    }
}
