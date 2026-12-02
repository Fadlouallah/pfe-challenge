<?php

namespace App\Enum;

/**
 * Issue d'une recherche de produit par code-barres sur Open Food Facts.
 */
enum StatutRechercheProduit: string
{
    /** Produit trouvé : les allergènes renvoyés font autorité. */
    case TROUVE = 'trouve';

    /** Code-barres absent de la base : on conserve la saisie manuelle existante. */
    case INTROUVABLE = 'introuvable';

    /** API indisponible ou réponse incohérente : on ne modifie rien et on signale l'incertitude. */
    case ERREUR = 'erreur';
}
