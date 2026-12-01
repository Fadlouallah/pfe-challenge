<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use App\Repository\IngredientRepository;
use App\Repository\LigneCommandeRepository;
use App\Repository\MouvementStockRepository;
use App\Repository\PlatRepository;
use App\Service\CalculateurCout;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/gerant')]
#[IsGranted('ROLE_GERANT')]
class GerantController extends AbstractController
{
    #[Route('/tableau-de-bord', name: 'app_gerant_tableau')]
    public function tableau(
        PlatRepository $plats,
        LigneCommandeRepository $lignes,
        IngredientRepository $ingredients,
        MouvementStockRepository $mouvements,
        CommandeRepository $commandes,
        CalculateurCout $calculateur,
    ): Response {
        // Marge par plat (prix de vente − coût matière).
        $marges = [];
        foreach ($plats->findBy(['actif' => true], ['nom' => 'ASC']) as $plat) {
            $prix = (float) $plat->getPrixVente();
            $cout = (float) $calculateur->coutMatiere($plat);
            $marge = $prix - $cout;
            $marges[] = [
                'plat' => $plat,
                'prix' => $prix,
                'cout' => $cout,
                'marge' => $marge,
                'pct' => $prix > 0 ? $marge / $prix * 100 : 0.0,
            ];
        }
        usort($marges, static fn ($a, $b) => $b['marge'] <=> $a['marge']);

        // Suggestions de réapprovisionnement (ingrédients sous seuil + consommation moyenne).
        $reappro = [];
        foreach ($ingredients->findSousSeuil() as $ingredient) {
            $conso = $mouvements->consommationMoyenneParJour($ingredient, 30);
            $stock = (float) $ingredient->getStockCourant();
            $reappro[] = [
                'ingredient' => $ingredient,
                'stock' => $stock,
                'seuil' => (float) $ingredient->getSeuilAlerte(),
                'consoJour' => $conso,
                'couvertureJours' => $conso > 0 ? $stock / $conso : null,
                'suggestion' => max(ceil($conso * 7), (float) $ingredient->getSeuilAlerte() * 2 - $stock),
            ];
        }

        return $this->render('gerant/tableau_de_bord.html.twig', [
            'marges' => $marges,
            'bestSellers' => $lignes->platsLesPlusVendus(8),
            'reappro' => $reappro,
            'ca' => $lignes->chiffreAffaires(),
            'nbCommandes' => $commandes->count([]),
            'nbSousSeuil' => count($reappro),
        ]);
    }
}
