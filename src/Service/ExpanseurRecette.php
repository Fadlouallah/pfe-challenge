<?php

namespace App\Service;

use App\Domain\Consommation;
use App\Entity\Ingredient;
use App\Entity\Plat;
use App\Entity\Preparation;
use App\Enum\Unite;

/**
 * Développe une recette (plat ou préparation) en consommation d'ingrédients
 * bruts, de façon récursive à travers les préparations et avec conversion des
 * unités vers l'unité de base de chaque ingrédient.
 */
class ExpanseurRecette
{
    public function __construct(private readonly ConvertisseurUnite $convertisseur)
    {
    }

    /**
     * @return Consommation[] consommation d'ingrédients pour $portions portions du plat
     */
    public function pourPlat(Plat $plat, float $portions = 1.0): array
    {
        /** @var array<int, Consommation> $acc */
        $acc = [];
        foreach ($plat->getLignesRecette() as $ligne) {
            $this->traiterComposant(
                $ligne->getIngredient(),
                $ligne->getPreparation(),
                (float) $ligne->getQuantite(),
                $ligne->getUnite(),
                $portions,
                $acc,
            );
        }

        return array_values($acc);
    }

    /**
     * @return Consommation[] consommation d'ingrédients pour une quantité donnée de préparation
     */
    public function pourPreparation(Preparation $preparation, float $quantite, Unite $unite): array
    {
        /** @var array<int, Consommation> $acc */
        $acc = [];
        $this->traiterPreparation($preparation, $quantite, $unite, 1.0, $acc);

        return array_values($acc);
    }

    /** @param array<int, Consommation> $acc */
    private function traiterComposant(?Ingredient $ingredient, ?Preparation $preparation, float $quantite, Unite $unite, float $facteur, array &$acc): void
    {
        if ($ingredient !== null) {
            $base = $this->convertisseur->convertir($quantite, $unite, $ingredient->getUniteBase()) * $facteur;
            $this->ajouter($acc, $ingredient, $base);
        } elseif ($preparation !== null) {
            $this->traiterPreparation($preparation, $quantite, $unite, $facteur, $acc);
        }
    }

    /** @param array<int, Consommation> $acc */
    private function traiterPreparation(Preparation $preparation, float $quantite, Unite $unite, float $facteur, array &$acc): void
    {
        $rendement = (float) $preparation->getRendement();
        if ($rendement <= 0.0) {
            throw new \LogicException(sprintf('La préparation « %s » a un rendement nul ou négatif.', $preparation->getNom()));
        }

        // Quantité demandée ramenée à l'unité de rendement, puis ratio sur un lot.
        $quantiteDansRendement = $this->convertisseur->convertir($quantite, $unite, $preparation->getUniteRendement());
        $ratio = ($quantiteDansRendement / $rendement) * $facteur;

        foreach ($preparation->getLignes() as $ligne) {
            $this->traiterComposant(
                $ligne->getIngredient(),
                $ligne->getPreparationEnfant(),
                (float) $ligne->getQuantite(),
                $ligne->getUnite(),
                $ratio,
                $acc,
            );
        }
    }

    /** @param array<int, Consommation> $acc */
    private function ajouter(array &$acc, Ingredient $ingredient, float $quantiteBase): void
    {
        $id = spl_object_id($ingredient);
        $cumul = isset($acc[$id]) ? $acc[$id]->quantiteBase + $quantiteBase : $quantiteBase;
        $acc[$id] = new Consommation($ingredient, $cumul);
    }
}
