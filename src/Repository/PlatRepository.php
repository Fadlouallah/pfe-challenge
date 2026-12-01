<?php

namespace App\Repository;

use App\Entity\Plat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Plat>
 */
class PlatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plat::class);
    }

    /**
     * Plats actifs et disponibles (utilisé par l'écran de prise de commande).
     * @return Plat[]
     */
    public function findDisponibles(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.actif = true')
            ->andWhere('p.disponible = true')
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
