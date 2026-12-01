<?php

namespace App\Controller;

use App\Domain\Exception\StockInsuffisantException;
use App\Entity\LigneCommande;
use App\Enum\StatutCommande;
use App\Enum\StatutLigneCommande;
use App\Repository\LigneCommandeRepository;
use App\Service\CalculateurCout;
use App\Service\GestionnaireStock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cuisine')]
#[IsGranted('ROLE_CUISINE')]
class CuisineController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_cuisine')]
    public function index(LigneCommandeRepository $lignes): Response
    {
        return $this->render('cuisine/index.html.twig', ['groupes' => $this->construireGroupes($lignes)]);
    }

    #[Route('/ligne/{id}/avancer', name: 'app_cuisine_avancer', methods: ['POST'])]
    public function avancer(LigneCommande $ligne, GestionnaireStock $gestionnaire, CalculateurCout $calculateur): Response
    {
        $suivant = match ($ligne->getStatutLigne()) {
            StatutLigneCommande::EN_ATTENTE => StatutLigneCommande::EN_PREPARATION,
            StatutLigneCommande::EN_PREPARATION => StatutLigneCommande::PRET,
            StatutLigneCommande::PRET => StatutLigneCommande::SERVI,
            StatutLigneCommande::SERVI => StatutLigneCommande::SERVI,
        };

        if ($suivant === StatutLigneCommande::SERVI && $ligne->getStatutLigne() === StatutLigneCommande::PRET) {
            $plat = $ligne->getPlat();
            if ($plat !== null) {
                try {
                    // Passage à « servi » : décrémente le stock (récursif, transactionnel) et fige le coût.
                    $cout = $calculateur->coutMatiere($plat);
                    $gestionnaire->servirPlat($plat, $ligne->getQuantite(), $ligne);
                    $ligne->setCoutMatiereUnitaire($cout);
                } catch (StockInsuffisantException $e) {
                    $this->addFlash('error', $e->getMessage());

                    return $this->redirectToRoute('app_cuisine');
                }
            }
            $ligne->setStatutLigne(StatutLigneCommande::SERVI);
            $this->cloturerSiComplete($ligne);
            $this->em->flush();
        } elseif ($suivant !== $ligne->getStatutLigne()) {
            $ligne->setStatutLigne($suivant);
            $this->em->flush();
        }

        return $this->redirectToRoute('app_cuisine');
    }

    /** @return array<int, array{commande: \App\Entity\Commande, lignes: LigneCommande[]}> */
    private function construireGroupes(LigneCommandeRepository $lignes): array
    {
        $groupes = [];
        foreach ($lignes->findAPreparer() as $ligne) {
            $commande = $ligne->getCommande();
            $id = $commande->getId();
            $groupes[$id]['commande'] ??= $commande;
            $groupes[$id]['lignes'][] = $ligne;
        }

        return $groupes;
    }

    private function cloturerSiComplete(LigneCommande $ligne): void
    {
        $commande = $ligne->getCommande();
        foreach ($commande->getLignes() as $autre) {
            if ($autre->getStatutLigne() !== StatutLigneCommande::SERVI) {
                return;
            }
        }
        $commande->setStatut(StatutCommande::SERVIE);
        $commande->setDateService(new \DateTimeImmutable());
    }
}
