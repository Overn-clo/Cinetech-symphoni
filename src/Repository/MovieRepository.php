<?php

namespace App\Repository;

use App\Entity\Movie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Movie>
 */
class MovieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Movie::class);
    }

    /**
     * @return Movie[]
     */
    public function findAllWithCategory(): array
    {
        return $this->search(null);
    }

    /**
     * Liste les films avec leur catégorie en UNE seule requête (pas de N+1),
     * éventuellement filtrés par titre (paramètre lié, pas de concaténation SQL).
     *
     * @return Movie[]
     */
    public function search(?string $term): array
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->orderBy('m.id', 'DESC');

        if ($term !== null && trim($term) !== '') {
            $qb->andWhere('LOWER(m.title) LIKE :term')
                ->setParameter('term', '%' . mb_strtolower(trim($term)) . '%');
        }

        return $qb->getQuery()->getResult();
    }
}
