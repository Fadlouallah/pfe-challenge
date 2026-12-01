<?php

namespace App\Entity;

use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private string $numero = '';

    #[ORM\ManyToOne(targetEntity: TableResto::class)]
    private ?TableResto $table = null;

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    private ?Utilisateur $serveur = null;

    #[ORM\Column(enumType: StatutCommande::class)]
    private StatutCommande $statut = StatutCommande::OUVERTE;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateOuverture;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateService = null;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->dateOuverture = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;

        return $this;
    }

    public function getTable(): ?TableResto
    {
        return $this->table;
    }

    public function setTable(?TableResto $table): static
    {
        $this->table = $table;

        return $this;
    }

    public function getServeur(): ?Utilisateur
    {
        return $this->serveur;
    }

    public function setServeur(?Utilisateur $serveur): static
    {
        $this->serveur = $serveur;

        return $this;
    }

    public function getStatut(): StatutCommande
    {
        return $this->statut;
    }

    public function setStatut(StatutCommande $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateOuverture(): \DateTimeImmutable
    {
        return $this->dateOuverture;
    }

    public function setDateOuverture(\DateTimeImmutable $dateOuverture): static
    {
        $this->dateOuverture = $dateOuverture;

        return $this;
    }

    public function getDateService(): ?\DateTimeImmutable
    {
        return $this->dateService;
    }

    public function setDateService(?\DateTimeImmutable $dateService): static
    {
        $this->dateService = $dateService;

        return $this;
    }

    /** @return Collection<int, LigneCommande> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneCommande $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setCommande($this);
        }

        return $this;
    }

    public function removeLigne(LigneCommande $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            if ($ligne->getCommande() === $this) {
                $ligne->setCommande(null);
            }
        }

        return $this;
    }

    /** Total de vente de la commande (somme des prix figés × quantités). */
    public function getTotal(): string
    {
        $total = '0';
        foreach ($this->lignes as $ligne) {
            $total = bcadd($total, $ligne->getSousTotalVente(), 2);
        }

        return $total;
    }

    public function __toString(): string
    {
        return $this->numero;
    }
}
