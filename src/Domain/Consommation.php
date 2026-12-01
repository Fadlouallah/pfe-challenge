<?php

namespace App\Domain;

use App\Entity\Ingredient;

/**
 * Quantité d'un ingrédient brut consommée, exprimée dans son unité de base.
 */
final readonly class Consommation
{
    public function __construct(
        public Ingredient $ingredient,
        public float $quantiteBase,
    ) {
    }
}
