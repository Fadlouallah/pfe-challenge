<?php

namespace App\Twig;

use App\Enum\Allergene;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Filtre Twig traduisant une valeur d'allergène stockée (ex. « fruits_a_coque »)
 * en son libellé lisible (« Fruits à coque »).
 */
class AllergeneExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('allergene_label', [$this, 'label']),
        ];
    }

    public function label(string $valeur): string
    {
        return Allergene::tryFrom($valeur)?->label() ?? $valeur;
    }
}
