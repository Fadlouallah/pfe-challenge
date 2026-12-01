<?php

namespace App\Entity;

use App\Repository\PlatRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlatRepository::class)]
class Plat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $nom = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: Categorie::class, inversedBy: 'plats')]
    private ?Categorie $categorie = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $prixVente = '0';

    /** Disponibilité mise en cache (recalculée par la logique de stock au niveau 2). */
    #[ORM\Column(options: ['default' => true])]
    private bool $disponible = true;

    /**
     * Allergènes agrégés depuis la recette (cache, cf. niveau 4).
     * @var string[]
     */
    #[ORM\Column(type: 'json')]
    private array $allergenesCalcules = [];

    /** Faux si au moins un ingrédient de la recette n'a pas d'allergènes vérifiés. */
    #[ORM\Column(options: ['default' => true])]
    private bool $allergenesVerifies = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    /** @var Collection<int, LigneRecette> */
    #[ORM\OneToMany(targetEntity: LigneRecette::class, mappedBy: 'plat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignesRecette;

    public function __construct()
    {
        $this->lignesRecette = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getPrixVente(): string
    {
        return $this->prixVente;
    }

    public function setPrixVente(string $prixVente): static
    {
        $this->prixVente = $prixVente;

        return $this;
    }

    public function isDisponible(): bool
    {
        return $this->disponible;
    }

    public function setDisponible(bool $disponible): static
    {
        $this->disponible = $disponible;

        return $this;
    }

    /** @return string[] */
    public function getAllergenesCalcules(): array
    {
        return $this->allergenesCalcules;
    }

    /** @param string[] $allergenesCalcules */
    public function setAllergenesCalcules(array $allergenesCalcules): static
    {
        $this->allergenesCalcules = array_values($allergenesCalcules);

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

    /** @return Collection<int, LigneRecette> */
    public function getLignesRecette(): Collection
    {
        return $this->lignesRecette;
    }

    public function addLigneRecette(LigneRecette $ligne): static
    {
        if (!$this->lignesRecette->contains($ligne)) {
            $this->lignesRecette->add($ligne);
            $ligne->setPlat($this);
        }

        return $this;
    }

    public function removeLigneRecette(LigneRecette $ligne): static
    {
        if ($this->lignesRecette->removeElement($ligne)) {
            if ($ligne->getPlat() === $this) {
                $ligne->setPlat(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
