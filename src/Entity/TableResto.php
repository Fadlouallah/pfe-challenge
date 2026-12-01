<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Table de la salle.
 */
#[ORM\Entity]
class TableResto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $numero = '';

    #[ORM\Column(nullable: true)]
    private ?int $capacite = null;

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

    public function getCapacite(): ?int
    {
        return $this->capacite;
    }

    public function setCapacite(?int $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function __toString(): string
    {
        return 'Table '.$this->numero;
    }
}
