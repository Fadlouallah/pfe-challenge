<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Menu composé à prix fixe, structuré en sections (entrée/plat/dessert…),
 * chaque section proposant un choix de plats. Ce n'est pas un plat : à la
 * commande, il se déplie en lignes-enfants (les plats choisis).
 */
#[ORM\Entity]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $nom = '';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $prix = '0';

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    /** @var Collection<int, MenuSection> */
    #[ORM\OneToMany(targetEntity: MenuSection::class, mappedBy: 'menu', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => 'ASC'])]
    private Collection $sections;

    public function __construct()
    {
        $this->sections = new ArrayCollection();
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

    public function getPrix(): string
    {
        return $this->prix;
    }

    public function setPrix(string $prix): static
    {
        $this->prix = $prix;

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

    /** @return Collection<int, MenuSection> */
    public function getSections(): Collection
    {
        return $this->sections;
    }

    public function addSection(MenuSection $section): static
    {
        if (!$this->sections->contains($section)) {
            $this->sections->add($section);
            $section->setMenu($this);
        }

        return $this;
    }

    public function removeSection(MenuSection $section): static
    {
        if ($this->sections->removeElement($section)) {
            if ($section->getMenu() === $this) {
                $section->setMenu(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
