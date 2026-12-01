<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Entity\TableResto;
use App\Enum\StatutCommande;
use App\Enum\StatutLigneCommande;
use App\Repository\CommandeRepository;
use App\Repository\PlatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/salle')]
#[IsGranted('ROLE_SERVEUR')]
class SalleController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_salle')]
    public function index(CommandeRepository $commandes): Response
    {
        $tables = $this->em->getRepository(TableResto::class)->findBy([], ['numero' => 'ASC']);
        $ouvertes = $commandes->findBy(['statut' => StatutCommande::OUVERTE]);
        $parTable = [];
        foreach ($ouvertes as $commande) {
            if ($commande->getTable() !== null) {
                $parTable[$commande->getTable()->getId()] = $commande;
            }
        }

        return $this->render('salle/index.html.twig', [
            'tables' => $tables,
            'commandesParTable' => $parTable,
        ]);
    }

    #[Route('/table/{id}/commande', name: 'app_salle_nouvelle', methods: ['POST'])]
    public function nouvelleCommande(TableResto $table, CommandeRepository $commandes): Response
    {
        $existante = $commandes->findOneBy(['table' => $table, 'statut' => StatutCommande::OUVERTE]);
        if ($existante !== null) {
            return $this->redirectToRoute('app_salle_commande', ['id' => $existante->getId()]);
        }

        $commande = (new Commande())
            ->setNumero('CMD-'.(new \DateTimeImmutable())->format('ymd-His'))
            ->setTable($table)
            ->setServeur($this->getUser())
            ->setStatut(StatutCommande::OUVERTE);
        $this->em->persist($commande);
        $this->em->flush();

        return $this->redirectToRoute('app_salle_commande', ['id' => $commande->getId()]);
    }

    #[Route('/commande/{id}', name: 'app_salle_commande')]
    public function commande(Commande $commande, PlatRepository $plats): Response
    {
        $disponibles = $plats->findDisponibles();
        $parCategorie = [];
        foreach ($disponibles as $plat) {
            $cat = $plat->getCategorie()?->getNom() ?? 'Autres';
            $parCategorie[$cat][] = $plat;
        }

        return $this->render('salle/commande.html.twig', [
            'commande' => $commande,
            'platsParCategorie' => $parCategorie,
            'modifiable' => $commande->getStatut() === StatutCommande::OUVERTE,
        ]);
    }

    #[Route('/commande/{id}/ligne', name: 'app_salle_ajouter', methods: ['POST'])]
    public function ajouterLigne(Commande $commande, Request $request, PlatRepository $plats): Response
    {
        if ($commande->getStatut() !== StatutCommande::OUVERTE) {
            $this->addFlash('error', 'Cette commande a déjà été envoyée en cuisine.');

            return $this->redirectToRoute('app_salle_commande', ['id' => $commande->getId()]);
        }

        $plat = $plats->find((int) $request->request->get('plat_id'));
        if ($plat !== null && $plat->isDisponible()) {
            $ligne = (new LigneCommande())
                ->setPlat($plat)
                ->setQuantite(1)
                ->setStatutLigne(StatutLigneCommande::EN_ATTENTE)
                ->setPrixVenteUnitaire($plat->getPrixVente());
            $commande->addLigne($ligne);
            $this->em->persist($ligne);
            $this->em->flush();
        }

        return $this->redirectToRoute('app_salle_commande', ['id' => $commande->getId()]);
    }

    #[Route('/ligne/{id}/supprimer', name: 'app_salle_supprimer_ligne', methods: ['POST'])]
    public function supprimerLigne(LigneCommande $ligne): Response
    {
        $commande = $ligne->getCommande();
        if ($commande?->getStatut() === StatutCommande::OUVERTE) {
            $this->em->remove($ligne);
            $this->em->flush();
        }

        return $this->redirectToRoute('app_salle_commande', ['id' => $commande->getId()]);
    }

    #[Route('/commande/{id}/envoyer', name: 'app_salle_envoyer', methods: ['POST'])]
    public function envoyer(Commande $commande): Response
    {
        if ($commande->getStatut() === StatutCommande::OUVERTE && !$commande->getLignes()->isEmpty()) {
            $commande->setStatut(StatutCommande::ENVOYEE_CUISINE);
            $this->em->flush();
            $this->addFlash('success', 'Commande '.$commande->getNumero().' envoyée en cuisine.');

            return $this->redirectToRoute('app_salle');
        }

        $this->addFlash('error', 'Impossible d\'envoyer une commande vide.');

        return $this->redirectToRoute('app_salle_commande', ['id' => $commande->getId()]);
    }
}
