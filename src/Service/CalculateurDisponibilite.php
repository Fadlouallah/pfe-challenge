<?php

namespace App\Service;

use App\Entity\Plat;

/**
 * Détermine la disponibilité d'un plat à partir du stock de ses ingrédients.
 * Un plat est indisponible dès qu'un ingrédient manque pour au moins une portion.
 */
class CalculateurDisponibilite
{
    public function __construct(private readonly ExpanseurRecette $expanseur)
    {
    }

    /** Nombre de portions réalisables avec le stock courant. */
    public function portionsPossibles(Plat $plat): int
    {
        $consommations = $this->expanseur->pourPlat($plat, 1.0);
        if ($consommations === []) {
            return \PHP_INT_MAX; // plat sans recette : aucune contrainte de stock
        }

        $min = \PHP_INT_MAX;
        foreach ($consommations as $consommation) {
            if ($consommation->quantiteBase <= 0.0) {
                continue;
            }
            $possible = (int) floor((float) $consommation->ingredient->getStockCourant() / $consommation->quantiteBase);
            $min = min($min, $possible);
        }

        return $min;
    }

    public function estDisponible(Plat $plat): bool
    {
        return $this->portionsPossibles($plat) >= 1;
    }

    /** Met à jour l'indicateur de disponibilité du plat et renvoie sa valeur. */
    public function rafraichir(Plat $plat): bool
    {
        $disponible = $this->estDisponible($plat);
        $plat->setDisponible($disponible);

        return $disponible;
    }
}
