<?php

namespace App\Repository;

use App\Entity\LigneCommande;
use App\Enum\StatutCommande;
use App\Enum\StatutLigneCommande;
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
    /** Chiffre d'affaires cumulé (prix de vente figés × quantités) des commandes servies/payées. */
    public function chiffreAffaires(): string
    {
        $total = $this->createQueryBuilder('l')
            ->select('COALESCE(SUM(l.prixVenteUnitaire * l.quantite), 0)')
            ->join('l.commande', 'c')
            ->andWhere('c.statut IN (:statuts)')
            ->setParameter('statuts', [StatutCommande::SERVIE, StatutCommande::PAYEE])
            ->getQuery()
            ->getSingleScalarResult();

        return number_format((float) $total, 2, '.', '');
    }

    /**
     * Lignes à préparer en cuisine (commandes envoyées, lignes non servies).
     * @return LigneCommande[]
     */
    public function findAPreparer(): array
    {
        return $this->createQueryBuilder('l')
            ->join('l.commande', 'c')
            ->andWhere('c.statut = :envoye')
            ->andWhere('l.statutLigne != :servi')
            ->andWhere('l.plat IS NOT NULL')
            ->setParameter('envoye', StatutCommande::ENVOYEE_CUISINE)
            ->setParameter('servi', StatutLigneCommande::SERVI)
            ->orderBy('c.dateOuverture', 'ASC')
            ->addOrderBy('l.id', 'ASC')
            ->getQuery()
            ->getResult();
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
