<?php

namespace App\Enum;

/**
 * Statut d'une ligne de commande, piloté depuis l'écran cuisine (niveau 3).
 */
enum StatutLigneCommande: string
{
    case EN_ATTENTE = 'en_attente';
    case EN_PREPARATION = 'en_preparation';
    case PRET = 'pret';
    case SERVI = 'servi';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::EN_PREPARATION => 'En préparation',
            self::PRET => 'Prêt',
            self::SERVI => 'Servi',
        };
    }
}
