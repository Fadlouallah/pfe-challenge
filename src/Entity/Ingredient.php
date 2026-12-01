<?php

namespace App\Entity;

use App\Enum\Unite;
use App\Repository\IngredientRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: IngredientRepository::class)]
class Ingredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $nom = '';

    /** Unité de base dans laquelle le stock est tenu (g, ml ou pièce). */
    #[ORM\Column(enumType: Unite::class)]
    private Unite $uniteBase = Unite::G;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $stockCourant = '0';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    private string $seuilAlerte = '0';

    /** Coût matière par unité de base, en PMP (prix moyen pondéré). */
    #[ORM\Column(type: 'decimal', precision: 12, scale: 4)]
    private string $coutUnitaire = '0';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $codeBarres = null;

    /**
     * Allergènes déclarés, stockés comme liste de valeurs de l'enum Allergene.
     * @var string[]
     */
    #[ORM\Column(type: 'json')]
    private array $allergenes = [];

    /** Indique si les allergènes de cet ingrédient ont été vérifiés (cf. niveau 4). */
    #[ORM\Column(options: ['default' => false])]
    private bool $allergenesVerifies = false;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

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

    public function getUniteBase(): Unite
    {
        return $this->uniteBase;
    }

    public function setUniteBase(Unite $uniteBase): static
    {
        $this->uniteBase = $uniteBase;

        return $this;
    }

    public function getStockCourant(): string
    {
        return $this->stockCourant;
    }

    public function setStockCourant(string $stockCourant): static
    {
        $this->stockCourant = $stockCourant;

        return $this;
    }

    public function getSeuilAlerte(): string
    {
        return $this->seuilAlerte;
    }

    public function setSeuilAlerte(string $seuilAlerte): static
    {
        $this->seuilAlerte = $seuilAlerte;

        return $this;
    }

    public function getCoutUnitaire(): string
    {
        return $this->coutUnitaire;
    }

    public function setCoutUnitaire(string $coutUnitaire): static
    {
        $this->coutUnitaire = $coutUnitaire;

        return $this;
    }

    public function getCodeBarres(): ?string
    {
        return $this->codeBarres;
    }

    public function setCodeBarres(?string $codeBarres): static
    {
        $this->codeBarres = $codeBarres;

        return $this;
    }

    /** @return string[] */
    public function getAllergenes(): array
    {
        return $this->allergenes;
    }

    /** @param string[] $allergenes */
    public function setAllergenes(array $allergenes): static
    {
        $this->allergenes = array_values($allergenes);

        return $this;
    }

    public function isAllergenesVerifies(): bool
    {
        return $this->allergenesVerifies;
    }

    public function setAllergenesVerifies(bool $allergenesVerifies): static
    {
        $this->allergenesVerifies = $allergenesVerifies;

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

    public function isSousSeuil(): bool
    {
        return (float) $this->stockCourant <= (float) $this->seuilAlerte;
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
