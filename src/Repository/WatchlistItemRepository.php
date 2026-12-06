<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\WatchlistItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WatchlistItem>
 */
class WatchlistItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WatchlistItem::class);
    }

    /**
     * Éléments d'UN utilisateur (filtre propriétaire = protection anti-IDOR sur la liste),
     * film et catégorie chargés en une seule requête, filtrables par statut.
     *
     * @return WatchlistItem[]
     */
    public function findByOwner(User $owner, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('w')
            ->innerJoin('w.movie', 'm')
            ->innerJoin('m.category', 'c')
            ->addSelect('m', 'c')
            ->andWhere('w.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('w.addedAt', 'DESC')
            ->addOrderBy('w.id', 'DESC');

        if ($status !== null && $status !== '') {
            $qb->andWhere('w.status = :status')
                ->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Tous les statuts d'un utilisateur (pour le taux de complétion).
     *
     * @return list<string>
     */
    public function findStatusesByOwner(User $owner): array
    {
        $rows = $this->createQueryBuilder('w')
            ->select('w.status AS status')
            ->andWhere('w.owner = :owner')
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): string => (string) $row['status'], $rows);
    }
}
