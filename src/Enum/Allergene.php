<?php

namespace App\Enum;

/**
 * Les 14 allergènes à déclaration obligatoire (règlement UE n° 1169/2011).
 */
enum Allergene: string
{
    case GLUTEN = 'gluten';
    case CRUSTACES = 'crustaces';
    case OEUFS = 'oeufs';
    case POISSON = 'poisson';
    case ARACHIDES = 'arachides';
    case SOJA = 'soja';
    case LAIT = 'lait';
    case FRUITS_A_COQUE = 'fruits_a_coque';
    case CELERI = 'celeri';
    case MOUTARDE = 'moutarde';
    case SESAME = 'sesame';
    case SULFITES = 'sulfites';
    case LUPIN = 'lupin';
    case MOLLUSQUES = 'mollusques';

    public function label(): string
    {
        return match ($this) {
            self::GLUTEN => 'Gluten',
            self::CRUSTACES => 'Crustacés',
            self::OEUFS => 'Œufs',
            self::POISSON => 'Poisson',
            self::ARACHIDES => 'Arachides',
            self::SOJA => 'Soja',
            self::LAIT => 'Lait',
            self::FRUITS_A_COQUE => 'Fruits à coque',
            self::CELERI => 'Céleri',
            self::MOUTARDE => 'Moutarde',
            self::SESAME => 'Sésame',
            self::SULFITES => 'Sulfites',
            self::LUPIN => 'Lupin',
            self::MOLLUSQUES => 'Mollusques',
        };
    }
}
