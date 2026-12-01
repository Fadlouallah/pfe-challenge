<?php

namespace App\Repository;

use App\Entity\Ingredient;
use App\Entity\MouvementStock;
use App\Enum\TypeMouvement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MouvementStock>
 */
class MouvementStockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MouvementStock::class);
    }

    /**
     * Consommation moyenne journalière (sorties de vente) d'un ingrédient
     * sur les N derniers jours. Sert aux suggestions de réapprovisionnement.
     */
    public function consommationMoyenneParJour(Ingredient $ingredient, int $jours = 30): float
    {
        $depuis = new \DateTimeImmutable(sprintf('-%d days', $jours));

        $total = $this->createQueryBuilder('m')
            ->select('COALESCE(SUM(ABS(m.quantite)), 0)')
            ->andWhere('m.ingredient = :ing')
            ->andWhere('m.type = :type')
            ->andWhere('m.date >= :depuis')
            ->setParameter('ing', $ingredient)
            ->setParameter('type', TypeMouvement::SORTIE_VENTE)
            ->setParameter('depuis', $depuis)
            ->getQuery()
            ->getSingleScalarResult();

        return $jours > 0 ? (float) $total / $jours : 0.0;
    }
}
