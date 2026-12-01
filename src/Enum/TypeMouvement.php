<?php

namespace App\Enum;

/**
 * Nature d'un mouvement de stock (grand livre des stocks).
 * Le signe applique le sens : entrée (+) ou sortie (−).
 */
enum TypeMouvement: string
{
    case ENTREE_ACHAT = 'entree_achat';
    case SORTIE_VENTE = 'sortie_vente';
    case PERTE = 'perte';
    case AJUSTEMENT_INVENTAIRE = 'ajustement_inventaire';

    /** Sens par défaut du mouvement : +1 entrée, −1 sortie. L'ajustement peut être des deux signes. */
    public function sens(): int
    {
        return match ($this) {
            self::ENTREE_ACHAT => 1,
            self::SORTIE_VENTE, self::PERTE => -1,
            self::AJUSTEMENT_INVENTAIRE => 1,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::ENTREE_ACHAT => 'Entrée (achat)',
            self::SORTIE_VENTE => 'Sortie (vente)',
            self::PERTE => 'Perte',
            self::AJUSTEMENT_INVENTAIRE => 'Ajustement d\'inventaire',
        };
    }
}
