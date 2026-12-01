<?php

namespace App\Domain;

use App\Enum\DimensionUnite;
use App\Enum\Unite;

/**
 * Value object immuable : une quantité associée à une unité.
 */
final readonly class Mesure
{
    public function __construct(
        public float $quantite,
        public Unite $unite,
    ) {
    }

    public function dimension(): DimensionUnite
    {
        return $this->unite->dimension();
    }

    public function estCompatibleAvec(Unite $autre): bool
    {
        return $this->unite->dimension() === $autre->dimension();
    }

    public function __toString(): string
    {
        return rtrim(rtrim(number_format($this->quantite, 3, '.', ''), '0'), '.').' '.$this->unite->label();
    }
}
