<?php

namespace App\Service;

use App\Entity\Plat;

/**
 * Coût matière d'un plat, calculé récursivement à partir du coût unitaire (PMP)
 * des ingrédients bruts qui le composent.
 */
class CalculateurCout
{
    public function __construct(private readonly ExpanseurRecette $expanseur)
    {
    }

    public function coutMatiere(Plat $plat): string
    {
        $cout = 0.0;
        foreach ($this->expanseur->pourPlat($plat) as $consommation) {
            $cout += $consommation->quantiteBase * (float) $consommation->ingredient->getCoutUnitaire();
        }

        return number_format($cout, 4, '.', '');
    }

    public function marge(Plat $plat): string
    {
        return bcsub($plat->getPrixVente(), $this->coutMatiere($plat), 4);
    }
}
