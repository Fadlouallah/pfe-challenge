<?php

namespace App\Domain\Exception;

use App\Entity\Ingredient;

/**
 * Levée lorsqu'une sortie de stock ferait passer un ingrédient sous zéro.
 */
class StockInsuffisantException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?Ingredient $ingredient = null,
        public readonly ?float $demande = null,
        public readonly ?float $disponible = null,
    ) {
        parent::__construct($message);
    }

    public static function pour(Ingredient $ingredient, float $demande, float $disponible): self
    {
        return new self(
            sprintf(
                'Stock insuffisant pour « %s » : %.3f demandé, %.3f disponible (%s).',
                $ingredient->getNom(),
                $demande,
                $disponible,
                $ingredient->getUniteBase()->label(),
            ),
            $ingredient,
            $demande,
            $disponible,
        );
    }
}
