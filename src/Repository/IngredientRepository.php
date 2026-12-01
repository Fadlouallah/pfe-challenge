<?php

namespace App\Repository;

use App\Entity\Ingredient;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ingredient>
 */
class IngredientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ingredient::class);
    }

    /**
     * Ingrédients dont le stock courant est au niveau ou sous le seuil d'alerte.
     * @return Ingredient[]
     */
    public function findSousSeuil(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.actif = true')
            ->andWhere('i.stockCourant <= i.seuilAlerte')
            ->orderBy('i.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
