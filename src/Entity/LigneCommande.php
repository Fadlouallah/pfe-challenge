<?php

namespace App\Entity;

use App\Enum\StatutLigneCommande;
use App\Repository\LigneCommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne de commande. Elle porte un plat OU un menu. Dans le cas d'un menu, une
 * ligne parente « menu » regroupe des lignes-enfants (les plats choisis).
 * Le prix de vente et le coût matière sont FIGÉS au moment du service.
 */
#[ORM\Entity(repositoryClass: LigneCommandeRepository::class)]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Commande::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Commande $commande = null;

    #[ORM\ManyToOne(targetEntity: Plat::class)]
    private ?Plat $plat = null;

    #[ORM\ManyToOne(targetEntity: Menu::class)]
    private ?Menu $menu = null;

    /** Ligne-menu parente, si cette ligne est un plat choisi au sein d'un menu. */
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'enfants')]
    private ?self $ligneParent = null;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'ligneParent', cascade: ['persist', 'remove'])]
    private Collection $enfants;

    #[ORM\Column(options: ['default' => 1])]
    private int $quantite = 1;

    #[ORM\Column(enumType: StatutLigneCommande::class)]
    private StatutLigneCommande $statutLigne = StatutLigneCommande::EN_ATTENTE;

    /** Prix de vente unitaire figé au service. */
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $prixVenteUnitaire = '0';

    /** Coût matière unitaire figé au service. */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 4)]
    private string $coutMatiereUnitaire = '0';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $commentaire = null;

    public function __construct()
    {
        $this->enfants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommande(): ?Commande
    {
        return $this->commande;
    }

    public function setCommande(?Commande $commande): static
    {
        $this->commande = $commande;

        return $this;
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

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;

        return $this;
    }

    public function getLigneParent(): ?self
    {
        return $this->ligneParent;
    }

    public function setLigneParent(?self $ligneParent): static
    {
        $this->ligneParent = $ligneParent;

        return $this;
    }

    /** @return Collection<int, LigneCommande> */
    public function getEnfants(): Collection
    {
        return $this->enfants;
    }

    public function addEnfant(LigneCommande $enfant): static
    {
        if (!$this->enfants->contains($enfant)) {
            $this->enfants->add($enfant);
            $enfant->setLigneParent($this);
        }

        return $this;
    }

    public function removeEnfant(LigneCommande $enfant): static
    {
        if ($this->enfants->removeElement($enfant)) {
            if ($enfant->getLigneParent() === $this) {
                $enfant->setLigneParent(null);
            }
        }

        return $this;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getStatutLigne(): StatutLigneCommande
    {
        return $this->statutLigne;
    }

    public function setStatutLigne(StatutLigneCommande $statutLigne): static
    {
        $this->statutLigne = $statutLigne;

        return $this;
    }

    public function getPrixVenteUnitaire(): string
    {
        return $this->prixVenteUnitaire;
    }

    public function setPrixVenteUnitaire(string $prixVenteUnitaire): static
    {
        $this->prixVenteUnitaire = $prixVenteUnitaire;

        return $this;
    }

    public function getCoutMatiereUnitaire(): string
    {
        return $this->coutMatiereUnitaire;
    }

    public function setCoutMatiereUnitaire(string $coutMatiereUnitaire): static
    {
        $this->coutMatiereUnitaire = $coutMatiereUnitaire;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    public function getSousTotalVente(): string
    {
        return bcmul($this->prixVenteUnitaire, (string) $this->quantite, 2);
    }

    /** Marge unitaire = prix de vente − coût matière (figés). */
    public function getMargeUnitaire(): string
    {
        return bcsub($this->prixVenteUnitaire, $this->coutMatiereUnitaire, 4);
    }

    public function __toString(): string
    {
        return (string) ($this->plat ?? $this->menu);
    }
}
