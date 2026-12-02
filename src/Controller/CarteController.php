<?php

namespace App\Controller;

use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Carte publique destinée aux clients : plats par catégorie avec prix et
 * allergènes. Accessible sans authentification (cf. security.yaml).
 */
class CarteController extends AbstractController
{
    #[Route('/carte', name: 'app_carte', methods: ['GET'])]
    public function index(PlatRepository $plats): Response
    {
        $parCategorie = [];
        foreach ($plats->findPourCarte() as $plat) {
            $categorie = $plat->getCategorie()?->getNom() ?? 'Autres';
            $parCategorie[$categorie][] = $plat;
        }

        return $this->render('carte/index.html.twig', [
            'platsParCategorie' => $parCategorie,
        ]);
    }
}
