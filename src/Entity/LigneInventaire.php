<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne d'inventaire pour un ingrédient : stock théorique (figé au démarrage),
 * stock compté (saisi), et écart.
 */
#[ORM\Entity]
class LigneInventaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Inventaire::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Inventaire $inventaire = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    /** Stock théorique figé au démarrage de l'inventaire (unité de base). */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $stockTheorique = '0';

    /** Stock physiquement compté (unité de base). */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 3, nullable: true)]
    private ?string $stockCompte = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInventaire(): ?Inventaire
    {
        return $this->inventaire;
    }

    public function setInventaire(?Inventaire $inventaire): static
    {
        $this->inventaire = $inventaire;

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

    public function getStockTheorique(): string
    {
        return $this->stockTheorique;
    }

    public function setStockTheorique(string $stockTheorique): static
    {
        $this->stockTheorique = $stockTheorique;

        return $this;
    }

    public function getStockCompte(): ?string
    {
        return $this->stockCompte;
    }

    public function setStockCompte(?string $stockCompte): static
    {
        $this->stockCompte = $stockCompte;

        return $this;
    }

    /** Écart = stock compté − stock théorique (null tant que non compté). */
    public function getEcart(): ?string
    {
        if ($this->stockCompte === null) {
            return null;
        }

        return bcsub($this->stockCompte, $this->stockTheorique, 3);
    }
}
