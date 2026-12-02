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

    /**
     * Plats actifs pour la carte publique, ordonnés par catégorie puis par nom.
     * @return Plat[]
     */
    public function findPourCarte(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.categorie', 'c')->addSelect('c')
            ->andWhere('p.actif = true')
            ->orderBy('c.ordre', 'ASC')
            ->addOrderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
