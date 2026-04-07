<?php

namespace App\Repository;

use App\Entity\Note;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Note>
 */
class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /**
     * @return Note[]
     */
    public function findByFilters(?string $search, ?string $sort, ?string $order): array
    {
        $qb = $this->createQueryBuilder('n');

        if ($search !== null && $search !== '') {
            $qb
                ->andWhere('n.title LIKE :search OR n.content LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $sortField = $sort === 'createdAt' ? 'n.createdAt' : 'n.id';
        $sortOrder = strtolower((string) $order) === 'asc' ? 'ASC' : 'DESC';

        $qb->orderBy($sortField, $sortOrder);

        return $qb->getQuery()->getResult();
    }
}
