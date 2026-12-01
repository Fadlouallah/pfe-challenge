<?php

namespace App\Entity;

use App\Enum\TypeMouvement;
use App\Repository\MouvementStockRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Grand livre des stocks : toute variation de stock d'un ingrédient passe par un
 * mouvement, ce qui garantit une traçabilité complète. La quantité est signée et
 * exprimée dans l'unité de base de l'ingrédient. L'origine référence la pièce qui
 * a provoqué le mouvement (achat, vente, perte ou inventaire).
 */
#[ORM\Entity(repositoryClass: MouvementStockRepository::class)]
#[ORM\Index(fields: ['ingredient'])]
#[ORM\Index(fields: ['date'])]
class MouvementStock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(enumType: TypeMouvement::class)]
    private TypeMouvement $type = TypeMouvement::AJUSTEMENT_INVENTAIRE;

    /** Quantité signée (+ entrée / − sortie), dans l'unité de base de l'ingrédient. */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $quantite = '0';

    /** Stock de l'ingrédient après application du mouvement (instantané d'audit). */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 3, nullable: true)]
    private ?string $stockApres = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $date;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $commentaire = null;

    // --- Origine (une seule renseignée selon le type) ---

    #[ORM\ManyToOne(targetEntity: LigneAchat::class)]
    private ?LigneAchat $ligneAchat = null;

    #[ORM\ManyToOne(targetEntity: LigneCommande::class)]
    private ?LigneCommande $ligneCommande = null;

    #[ORM\ManyToOne(targetEntity: LigneInventaire::class)]
    private ?LigneInventaire $ligneInventaire = null;

    #[ORM\ManyToOne(targetEntity: Perte::class)]
    private ?Perte $perte = null;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getType(): TypeMouvement
    {
        return $this->type;
    }

    public function setType(TypeMouvement $type): static
    {
        $this->type = $type;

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

    public function getStockApres(): ?string
    {
        return $this->stockApres;
    }

    public function setStockApres(?string $stockApres): static
    {
        $this->stockApres = $stockApres;

        return $this;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): static
    {
        $this->date = $date;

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

    public function getLigneAchat(): ?LigneAchat
    {
        return $this->ligneAchat;
    }

    public function setLigneAchat(?LigneAchat $ligneAchat): static
    {
        $this->ligneAchat = $ligneAchat;

        return $this;
    }

    public function getLigneCommande(): ?LigneCommande
    {
        return $this->ligneCommande;
    }

    public function setLigneCommande(?LigneCommande $ligneCommande): static
    {
        $this->ligneCommande = $ligneCommande;

        return $this;
    }

    public function getLigneInventaire(): ?LigneInventaire
    {
        return $this->ligneInventaire;
    }

    public function setLigneInventaire(?LigneInventaire $ligneInventaire): static
    {
        $this->ligneInventaire = $ligneInventaire;

        return $this;
    }

    public function getPerte(): ?Perte
    {
        return $this->perte;
    }

    public function setPerte(?Perte $perte): static
    {
        $this->perte = $perte;

        return $this;
    }
}
