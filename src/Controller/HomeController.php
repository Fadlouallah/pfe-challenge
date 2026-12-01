<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_accueil')]
    public function accueil(): Response
    {
        // Redirige chaque utilisateur vers son écran principal selon son rôle.
        if ($this->isGranted('ROLE_GERANT')) {
            return $this->redirectToRoute('app_gerant_tableau');
        }
        if ($this->isGranted('ROLE_CUISINE')) {
            return $this->redirectToRoute('app_cuisine');
        }
        if ($this->isGranted('ROLE_SERVEUR')) {
            return $this->redirectToRoute('app_salle');
        }

        return $this->redirectToRoute('app_login');
    }
}
