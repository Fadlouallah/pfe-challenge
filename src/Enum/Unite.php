<?php

namespace App\Enum;

/**
 * Unités de mesure gérées. Chaque unité appartient à une dimension et possède
 * un facteur de conversion vers l'unité de base de sa dimension (g, ml ou pièce).
 */
enum Unite: string
{
    case G = 'g';
    case KG = 'kg';
    case ML = 'ml';
    case CL = 'cl';
    case L = 'l';
    case PIECE = 'piece';

    public function dimension(): DimensionUnite
    {
        return match ($this) {
            self::G, self::KG => DimensionUnite::MASSE,
            self::ML, self::CL, self::L => DimensionUnite::VOLUME,
            self::PIECE => DimensionUnite::UNITE,
        };
    }

    /** Facteur multiplicatif pour convertir une quantité de cette unité vers l'unité de base. */
    public function facteurVersBase(): float
    {
        return match ($this) {
            self::G, self::ML, self::PIECE => 1.0,
            self::CL => 10.0,
            self::KG, self::L => 1000.0,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::G => 'g',
            self::KG => 'kg',
            self::ML => 'ml',
            self::CL => 'cl',
            self::L => 'l',
            self::PIECE => 'pièce',
        };
    }
}
