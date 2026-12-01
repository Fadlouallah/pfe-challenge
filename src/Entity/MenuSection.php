<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Section d'un menu (ex. « Entrée au choix »), proposant plusieurs plats.
 */
#[ORM\Entity]
class MenuSection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Menu::class, inversedBy: 'sections')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Menu $menu = null;

    #[ORM\Column(length: 100)]
    private string $libelle = '';

    #[ORM\Column(options: ['default' => 0])]
    private int $ordre = 0;

    /** @var Collection<int, ChoixMenu> */
    #[ORM\OneToMany(targetEntity: ChoixMenu::class, mappedBy: 'menuSection', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $choix;

    public function __construct()
    {
        $this->choix = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getOrdre(): int
    {
        return $this->ordre;
    }

    public function setOrdre(int $ordre): static
    {
        $this->ordre = $ordre;

        return $this;
    }

    /** @return Collection<int, ChoixMenu> */
    public function getChoix(): Collection
    {
        return $this->choix;
    }

    public function addChoix(ChoixMenu $choix): static
    {
        if (!$this->choix->contains($choix)) {
            $this->choix->add($choix);
            $choix->setMenuSection($this);
        }

        return $this;
    }

    public function removeChoix(ChoixMenu $choix): static
    {
        if ($this->choix->removeElement($choix)) {
            if ($choix->getMenuSection() === $this) {
                $choix->setMenuSection(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->libelle;
    }
}
