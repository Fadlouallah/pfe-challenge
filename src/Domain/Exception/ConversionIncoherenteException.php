<?php

namespace App\Domain\Exception;

use App\Enum\Unite;

/**
 * Levée lorsqu'on tente de convertir entre deux unités de dimensions
 * différentes (ex. kg → pièce).
 */
class ConversionIncoherenteException extends \RuntimeException
{
    public static function entre(Unite $de, Unite $vers): self
    {
        return new self(sprintf(
            'Conversion incohérente de %s (%s) vers %s (%s) : dimensions différentes.',
            $de->label(),
            $de->dimension()->label(),
            $vers->label(),
            $vers->dimension()->label(),
        ));
    }
}
