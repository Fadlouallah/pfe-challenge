<?php

namespace App\Service;

use App\Domain\Consommation;
use App\Domain\Exception\StockInsuffisantException;
use App\Entity\Ingredient;
use App\Entity\LigneCommande;
use App\Entity\MouvementStock;
use App\Entity\Perte;
use App\Entity\Plat;
use App\Enum\TypeMouvement;
use App\Repository\PlatRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Applique les sorties de stock issues du service des plats et des pertes.
 *
 * Toute sortie est faite dans une transaction Doctrine avec verrouillage
 * pessimiste des ingrédients concernés (anti-concurrence), refuse de passer
 * sous zéro, et trace chaque variation dans le grand livre (MouvementStock).
 */
class GestionnaireStock
{
    private const EPSILON = 1e-6;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ExpanseurRecette $expanseur,
        private readonly ConvertisseurUnite $convertisseur,
        private readonly CalculateurDisponibilite $disponibilite,
        private readonly PlatRepository $plats,
    ) {
    }

    /**
     * Sert $quantite portions d'un plat : décrémente récursivement les stocks.
     *
     * @throws StockInsuffisantException si un ingrédient manque
     */
    public function servirPlat(Plat $plat, int $quantite = 1, ?LigneCommande $ligne = null, ?\DateTimeImmutable $date = null): void
    {
        if ($quantite < 1) {
            throw new \InvalidArgumentException('La quantité servie doit être au moins 1.');
        }

        $consommations = $this->expanseur->pourPlat($plat, (float) $quantite);
        $commentaire = sprintf('Vente : %s ×%d', $plat->getNom(), $quantite);

        $this->appliquerSorties($consommations, TypeMouvement::SORTIE_VENTE, $date ?? new \DateTimeImmutable(), $commentaire, $ligne, null);
        $this->rafraichirDisponibilites();
    }

    /**
     * Enregistre une perte et décrémente le stock de l'ingrédient concerné.
     *
     * @throws StockInsuffisantException
     */
    public function enregistrerPerte(Perte $perte): void
    {
        $ingredient = $perte->getIngredient();
        if ($ingredient === null) {
            throw new \InvalidArgumentException('La perte doit cibler un ingrédient.');
        }

        $base = $this->convertisseur->convertir((float) $perte->getQuantite(), $perte->getUnite(), $ingredient->getUniteBase());
        $consommation = new Consommation($ingredient, $base);

        $this->em->wrapInTransaction(function () use ($perte, $consommation): void {
            $this->em->persist($perte);
            $this->appliquerSortiesVerrouillees(
                [$consommation],
                TypeMouvement::PERTE,
                $perte->getDate(),
                'Perte : '.$perte->getMotif()->label(),
                null,
                $perte,
            );
        });

        $this->rafraichirDisponibilites();
    }

    /**
     * Recalcule la disponibilité de tous les plats (après une variation de stock).
     */
    public function rafraichirDisponibilites(): void
    {
        foreach ($this->plats->findAll() as $plat) {
            $this->disponibilite->rafraichir($plat);
        }
        $this->em->flush();
    }

    /**
     * @param Consommation[] $consommations
     */
    private function appliquerSorties(array $consommations, TypeMouvement $type, \DateTimeImmutable $date, string $commentaire, ?LigneCommande $ligne, ?Perte $perte): void
    {
        if ($consommations === []) {
            return;
        }

        $this->em->wrapInTransaction(function () use ($consommations, $type, $date, $commentaire, $ligne, $perte): void {
            $this->appliquerSortiesVerrouillees($consommations, $type, $date, $commentaire, $ligne, $perte);
        });
    }

    /**
     * À appeler uniquement dans une transaction ouverte.
     *
     * @param Consommation[] $consommations
     */
    private function appliquerSortiesVerrouillees(array $consommations, TypeMouvement $type, \DateTimeImmutable $date, string $commentaire, ?LigneCommande $ligne, ?Perte $perte): void
    {
        // 1) Verrouillage pessimiste de tous les ingrédients concernés.
        foreach ($consommations as $consommation) {
            $this->em->lock($consommation->ingredient, LockMode::PESSIMISTIC_WRITE);
        }

        // 2) Vérification préalable (tout ou rien).
        foreach ($consommations as $consommation) {
            $stock = (float) $consommation->ingredient->getStockCourant();
            if ($stock + self::EPSILON < $consommation->quantiteBase) {
                throw StockInsuffisantException::pour($consommation->ingredient, $consommation->quantiteBase, $stock);
            }
        }

        // 3) Décrément + traçabilité.
        foreach ($consommations as $consommation) {
            $this->decrementer($consommation->ingredient, $consommation->quantiteBase, $type, $date, $commentaire, $ligne, $perte);
        }
    }

    private function decrementer(Ingredient $ingredient, float $base, TypeMouvement $type, \DateTimeImmutable $date, string $commentaire, ?LigneCommande $ligne, ?Perte $perte): void
    {
        $nouveau = (float) $ingredient->getStockCourant() - $base;
        $ingredient->setStockCourant(number_format($nouveau, 3, '.', ''));

        $mouvement = (new MouvementStock())
            ->setIngredient($ingredient)
            ->setType($type)
            ->setQuantite(number_format(-$base, 3, '.', ''))
            ->setStockApres(number_format($nouveau, 3, '.', ''))
            ->setDate($date)
            ->setCommentaire($commentaire)
            ->setLigneCommande($ligne)
            ->setPerte($perte);

        $this->em->persist($mouvement);
    }
}
