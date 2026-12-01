<?php

namespace App\Enum;

enum StatutCommande: string
{
    case OUVERTE = 'ouverte';
    case ENVOYEE_CUISINE = 'envoyee_cuisine';
    case SERVIE = 'servie';
    case PAYEE = 'payee';
    case ANNULEE = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::OUVERTE => 'Ouverte',
            self::ENVOYEE_CUISINE => 'Envoyée en cuisine',
            self::SERVIE => 'Servie',
            self::PAYEE => 'Payée',
            self::ANNULEE => 'Annulée',
        };
    }
}
