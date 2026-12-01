<?php

namespace App\Repository;

use App\Entity\LigneCommande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LigneCommande>
 */
class LigneCommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneCommande::class);
    }

    /**
     * Plats les plus vendus (quantités cumulées sur les lignes rattachées à un plat).
     * @return array<int, array{nom: string, quantite: string}>
     */
    public function platsLesPlusVendus(int $limite = 10): array
    {
        return $this->createQueryBuilder('l')
            ->select('p.nom AS nom', 'SUM(l.quantite) AS quantite')
            ->join('l.plat', 'p')
            ->groupBy('p.id')
            ->orderBy('quantite', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }
}
