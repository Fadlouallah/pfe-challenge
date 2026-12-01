<?php

namespace App\Entity;

use App\Enum\Unite;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne de recette d'un plat : un composant (ingrédient OU préparation —
 * exactement un des deux) avec une quantité et une unité.
 */
#[ORM\Entity]
class LigneRecette
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Plat::class, inversedBy: 'lignesRecette')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Plat $plat = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    private ?Ingredient $ingredient = null;

    #[ORM\ManyToOne(targetEntity: Preparation::class)]
    private ?Preparation $preparation = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $quantite = '0';

    #[ORM\Column(enumType: Unite::class)]
    private Unite $unite = Unite::G;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlat(): ?Plat
    {
        return $this->plat;
    }

    public function setPlat(?Plat $plat): static
    {
        $this->plat = $plat;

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

    public function getPreparation(): ?Preparation
    {
        return $this->preparation;
    }

    public function setPreparation(?Preparation $preparation): static
    {
        $this->preparation = $preparation;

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

    public function getComposant(): Ingredient|Preparation|null
    {
        return $this->ingredient ?? $this->preparation;
    }
}
