<?php

namespace App\Entity;

use App\Enum\StatutInventaire;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Inventaire physique : à la clôture, les écarts entre stock théorique et stock
 * compté génèrent des mouvements d'ajustement.
 */
#[ORM\Entity]
class Inventaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateInventaire;

    #[ORM\Column(enumType: StatutInventaire::class)]
    private StatutInventaire $statut = StatutInventaire::EN_COURS;

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    private ?Utilisateur $utilisateur = null;

    /** @var Collection<int, LigneInventaire> */
    #[ORM\OneToMany(targetEntity: LigneInventaire::class, mappedBy: 'inventaire', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->dateInventaire = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateInventaire(): \DateTimeImmutable
    {
        return $this->dateInventaire;
    }

    public function setDateInventaire(\DateTimeImmutable $dateInventaire): static
    {
        $this->dateInventaire = $dateInventaire;

        return $this;
    }

    public function getStatut(): StatutInventaire
    {
        return $this->statut;
    }

    public function setStatut(StatutInventaire $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }

    /** @return Collection<int, LigneInventaire> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneInventaire $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setInventaire($this);
        }

        return $this;
    }

    public function removeLigne(LigneInventaire $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            if ($ligne->getInventaire() === $this) {
                $ligne->setInventaire(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return 'Inventaire du '.$this->dateInventaire->format('d/m/Y');
    }
}
