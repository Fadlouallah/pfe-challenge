<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Plat;
use App\Enum\StatutRechercheProduit;
use App\Service\OpenFoodFacts\ClientOpenFoodFacts;

/**
 * Orchestration des allergènes (niveau 4) :
 *  - enrichissement d'un ingrédient depuis Open Food Facts via son code-barres ;
 *  - agrégation des allergènes d'un plat à partir de sa recette dépliée.
 *
 * Principe de sûreté : on ne remplace jamais une donnée vérifiée par une donnée
 * manquante. Si l'API est indisponible ou le produit introuvable, la saisie
 * manuelle existante est conservée et l'incertitude est signalée.
 */
class SynchroniseurAllergenes
{
    public function __construct(
        private readonly ClientOpenFoodFacts $client,
        private readonly ExpanseurRecette $expanseur,
    ) {
    }

    /**
     * Met à jour les allergènes d'un ingrédient depuis Open Food Facts.
     * Ne modifie l'ingrédient que si le produit est effectivement trouvé.
     *
     * @return StatutRechercheProduit issue de la recherche (pour le rapport)
     */
    public function enrichirIngredient(Ingredient $ingredient): StatutRechercheProduit
    {
        $code = $ingredient->getCodeBarres();
        if ($code === null || trim($code) === '') {
            // Pas de code-barres : rien à vérifier automatiquement, saisie manuelle conservée.
            return StatutRechercheProduit::INTROUVABLE;
        }

        $resultat = $this->client->chercherAllergenes($code);
        if ($resultat->estTrouve()) {
            $ingredient->setAllergenes($resultat->valeursAllergenes());
            $ingredient->setAllergenesVerifies(true);
        }

        // INTROUVABLE / ERREUR : on ne touche ni aux allergènes ni à l'indicateur.
        return $resultat->statut;
    }

    /**
     * Recalcule les allergènes agrégés d'un plat à partir de sa recette dépliée
     * (ingrédients bruts, préparations comprises, de façon récursive).
     *
     * Le plat est marqué « non vérifié » dès qu'au moins un ingrédient de sa
     * recette n'a pas d'allergènes vérifiés.
     */
    public function recalculerPlat(Plat $plat): void
    {
        $allergenes = [];
        $tousVerifies = true;

        foreach ($this->expanseur->pourPlat($plat) as $consommation) {
            $ingredient = $consommation->ingredient;
            foreach ($ingredient->getAllergenes() as $valeur) {
                $allergenes[$valeur] = true;
            }
            if (!$ingredient->isAllergenesVerifies()) {
                $tousVerifies = false;
            }
        }

        $plat->setAllergenesCalcules(array_keys($allergenes));
        $plat->setAllergenesVerifies($tousVerifies);
    }
}
