<?php

namespace App\Service\OpenFoodFacts;

use App\Enum\Allergene;
use App\Enum\StatutRechercheProduit;

/**
 * Résultat d'une recherche de produit sur Open Food Facts : un statut et,
 * si le produit est trouvé, la liste des allergènes déclarés (mappés sur
 * l'enum interne Allergene) et le nom du produit.
 */
final readonly class ResultatProduit
{
    /**
     * @param Allergene[] $allergenes
     */
    public function __construct(
        public StatutRechercheProduit $statut,
        public array $allergenes = [],
        public ?string $nomProduit = null,
    ) {
    }

    public static function trouve(array $allergenes, ?string $nomProduit): self
    {
        return new self(StatutRechercheProduit::TROUVE, $allergenes, $nomProduit);
    }

    public static function introuvable(): self
    {
        return new self(StatutRechercheProduit::INTROUVABLE);
    }

    public static function erreur(): self
    {
        return new self(StatutRechercheProduit::ERREUR);
    }

    public function estTrouve(): bool
    {
        return $this->statut === StatutRechercheProduit::TROUVE;
    }

    /**
     * @return string[] valeurs de l'enum Allergene (pour stockage)
     */
    public function valeursAllergenes(): array
    {
        return array_map(static fn (Allergene $a): string => $a->value, $this->allergenes);
    }
}
