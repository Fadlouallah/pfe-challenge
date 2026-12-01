<?php

namespace App\Service;

use App\Entity\Inventaire;
use App\Entity\LigneInventaire;
use App\Entity\MouvementStock;
use App\Enum\StatutInventaire;
use App\Enum\TypeMouvement;
use App\Repository\IngredientRepository;
use App\Repository\PlatRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Inventaire physique : démarrage (figer le stock théorique) et clôture
 * (calcul des écarts et génération des mouvements d'ajustement).
 */
class ServiceInventaire
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly IngredientRepository $ingredients,
        private readonly CalculateurDisponibilite $disponibilite,
        private readonly PlatRepository $plats,
    ) {
    }

    /**
     * Crée une ligne par ingrédient actif, en figeant le stock théorique courant.
     */
    public function demarrer(Inventaire $inventaire): void
    {
        foreach ($this->ingredients->findBy(['actif' => true], ['nom' => 'ASC']) as $ingredient) {
            $ligne = (new LigneInventaire())
                ->setIngredient($ingredient)
                ->setStockTheorique($ingredient->getStockCourant());
            $inventaire->addLigne($ligne);
            $this->em->persist($ligne);
        }

        $inventaire->setStatut(StatutInventaire::EN_COURS);
        $this->em->persist($inventaire);
        $this->em->flush();
    }

    /**
     * Clôture l'inventaire : pour chaque ligne comptée, ajuste le stock réel et
     * génère un mouvement d'ajustement tracé.
     */
    public function cloturer(Inventaire $inventaire): void
    {
        $this->em->wrapInTransaction(function () use ($inventaire): void {
            foreach ($inventaire->getLignes() as $ligne) {
                $compte = $ligne->getStockCompte();
                if ($compte === null) {
                    continue;
                }

                $ingredient = $ligne->getIngredient();
                $this->em->lock($ingredient, LockMode::PESSIMISTIC_WRITE);

                $actuel = (float) $ingredient->getStockCourant();
                $delta = (float) $compte - $actuel;
                if (abs($delta) < 1e-6) {
                    continue;
                }

                $ingredient->setStockCourant(number_format((float) $compte, 3, '.', ''));

                $mouvement = (new MouvementStock())
                    ->setIngredient($ingredient)
                    ->setType(TypeMouvement::AJUSTEMENT_INVENTAIRE)
                    ->setQuantite(number_format($delta, 3, '.', ''))
                    ->setStockApres(number_format((float) $compte, 3, '.', ''))
                    ->setDate(new \DateTimeImmutable())
                    ->setCommentaire('Ajustement d\'inventaire')
                    ->setLigneInventaire($ligne);
                $this->em->persist($mouvement);
            }

            $inventaire->setStatut(StatutInventaire::CLOTURE);
        });

        foreach ($this->plats->findAll() as $plat) {
            $this->disponibilite->rafraichir($plat);
        }
        $this->em->flush();
    }
}
