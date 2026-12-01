<?php

namespace App\Entity;

use App\Enum\Unite;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Préparation de base réutilisable (sauce, pâte, fond…), composée d'ingrédients
 * et/ou d'autres préparations. Traitée comme une recette : à la vente, la
 * consommation est répercutée récursivement sur les ingrédients bruts, mise à
 * l'échelle par le rendement (quantité produite pour un lot).
 */
#[ORM\Entity]
class Preparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $nom = '';

    /** Unité dans laquelle est exprimé le rendement. */
    #[ORM\Column(enumType: Unite::class)]
    private Unite $uniteRendement = Unite::G;

    /** Quantité produite par un lot de la préparation (dans l'unité de rendement). */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $rendement = '0';

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    /** @var Collection<int, LignePreparation> */
    #[ORM\OneToMany(targetEntity: LignePreparation::class, mappedBy: 'preparation', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getUniteRendement(): Unite
    {
        return $this->uniteRendement;
    }

    public function setUniteRendement(Unite $uniteRendement): static
    {
        $this->uniteRendement = $uniteRendement;

        return $this;
    }

    public function getRendement(): string
    {
        return $this->rendement;
    }

    public function setRendement(string $rendement): static
    {
        $this->rendement = $rendement;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    /** @return Collection<int, LignePreparation> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LignePreparation $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setPreparation($this);
        }

        return $this;
    }

    public function removeLigne(LignePreparation $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            if ($ligne->getPreparation() === $this) {
                $ligne->setPreparation(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
