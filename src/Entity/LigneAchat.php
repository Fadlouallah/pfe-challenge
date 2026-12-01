<?php

namespace App\Entity;

use App\Enum\Unite;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne d'achat : quantité d'un ingrédient à un prix unitaire daté (par l'achat).
 */
#[ORM\Entity]
class LigneAchat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Achat::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Achat $achat = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $quantite = '0';

    #[ORM\Column(enumType: Unite::class)]
    private Unite $unite = Unite::G;

    /** Prix d'achat unitaire (pour l'unité saisie), à la date de l'achat. */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 4)]
    private string $prixUnitaire = '0';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAchat(): ?Achat
    {
        return $this->achat;
    }

    public function setAchat(?Achat $achat): static
    {
        $this->achat = $achat;

        return $this;
    }

    public function getIngredient(): ?Ingredient
    {
        return $this->ingredient;
    }

    public function setIngredient(?Ingredient $ingredient): static
    {
        $this->ingredient = $ingredient;

        return $this;
    }

    public function getQuantite(): string
    {
        return $this->quantite;
    }

    public function setQuantite(string $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function setUnite(Unite $unite): static
    {
        $this->unite = $unite;

        return $this;
    }

    public function getPrixUnitaire(): string
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(string $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;

        return $this;
    }

    public function getMontant(): string
    {
        return bcmul($this->quantite, $this->prixUnitaire, 2);
    }
}
