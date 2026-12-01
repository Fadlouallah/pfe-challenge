<?php

namespace App\Service;

use App\Domain\Exception\ConversionIncoherenteException;
use App\Domain\Mesure;
use App\Enum\Unite;

/**
 * Conversions d'unités au sein d'une même dimension (masse, volume, unité).
 * Toute conversion entre dimensions différentes est refusée.
 */
class ConvertisseurUnite
{
    public function sontCompatibles(Unite $a, Unite $b): bool
    {
        return $a->dimension() === $b->dimension();
    }

    /**
     * Convertit une quantité de l'unité $de vers l'unité $vers.
     *
     * @throws ConversionIncoherenteException si les dimensions diffèrent
     */
    public function convertir(float $quantite, Unite $de, Unite $vers): float
    {
        if (!$this->sontCompatibles($de, $vers)) {
            throw ConversionIncoherenteException::entre($de, $vers);
        }

        // Passage par l'unité de base de la dimension.
        $base = $quantite * $de->facteurVersBase();

        return $base / $vers->facteurVersBase();
    }

    public function versBase(float $quantite, Unite $de): float
    {
        return $quantite * $de->facteurVersBase();
    }

    public function convertirMesure(Mesure $mesure, Unite $vers): Mesure
    {
        return new Mesure($this->convertir($mesure->quantite, $mesure->unite, $vers), $vers);
    }
}
