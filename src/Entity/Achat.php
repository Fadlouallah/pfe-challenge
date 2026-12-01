<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * En-tête d'un achat auprès d'un fournisseur. À la réception, chaque ligne
 * génère un mouvement de stock d'entrée et met à jour le PMP de l'ingrédient.
 */
#[ORM\Entity]
class Achat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Fournisseur::class, inversedBy: 'achats')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Fournisseur $fournisseur = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateAchat;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $reference = null;

    /** @var Collection<int, LigneAchat> */
    #[ORM\OneToMany(targetEntity: LigneAchat::class, mappedBy: 'achat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->dateAchat = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFournisseur(): ?Fournisseur
    {
        return $this->fournisseur;
    }

    public function setFournisseur(?Fournisseur $fournisseur): static
    {
        $this->fournisseur = $fournisseur;

        return $this;
    }

    public function getDateAchat(): \DateTimeImmutable
    {
        return $this->dateAchat;
    }

    public function setDateAchat(\DateTimeImmutable $dateAchat): static
    {
        $this->dateAchat = $dateAchat;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    /** @return Collection<int, LigneAchat> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneAchat $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setAchat($this);
        }

        return $this;
    }

    public function removeLigne(LigneAchat $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            if ($ligne->getAchat() === $this) {
                $ligne->setAchat(null);
            }
        }

        return $this;
    }

    public function getMontantTotal(): string
    {
        $total = '0';
        foreach ($this->lignes as $ligne) {
            $total = bcadd($total, $ligne->getMontant(), 2);
        }

        return $total;
    }

    public function __toString(): string
    {
        return sprintf('Achat #%s', $this->reference ?? $this->id);
    }
}
