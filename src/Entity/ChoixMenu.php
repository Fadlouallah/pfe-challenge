<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Plat proposé dans une section de menu, avec un éventuel supplément.
 */
#[ORM\Entity]
class ChoixMenu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: MenuSection::class, inversedBy: 'choix')]
    #[ORM\JoinColumn(nullable: false)]
    private ?MenuSection $menuSection = null;

    #[ORM\ManyToOne(targetEntity: Plat::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Plat $plat = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $supplement = '0';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMenuSection(): ?MenuSection
    {
        return $this->menuSection;
    }

    public function setMenuSection(?MenuSection $menuSection): static
    {
        $this->menuSection = $menuSection;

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

    public function getSupplement(): string
    {
        return $this->supplement;
    }

    public function setSupplement(string $supplement): static
    {
        $this->supplement = $supplement;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->plat;
    }
}
