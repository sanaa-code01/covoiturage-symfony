<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /** @return array{average: ?float, count: int} note moyenne reçue par un conducteur */
    public function ratingSummary(User $target): array
    {
        $row = $this->createQueryBuilder('r')
            ->select('AVG(r.rating) AS average', 'COUNT(r.id) AS total')
            ->where('r.target = :target')
            ->setParameter('target', $target)
            ->getQuery()
            ->getSingleResult();

        return [
            'average' => null !== $row['average'] ? round((float) $row['average'], 1) : null,
            'count' => (int) $row['total'],
        ];
    }

    /** @return list<Review> */
    public function findForTarget(User $target): array
    {
        return $this->findBy(['target' => $target], ['createdAt' => 'DESC']);
    }

    /** @return list<int> identifiants des réservations déjà notées par cet auteur */
    public function reviewedBookingIds(User $author): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.booking) AS bookingId')
            ->where('r.author = :author')
            ->setParameter('author', $author)
            ->getQuery()
            ->getArrayResult();

        return array_map(fn (array $row) => (int) $row['bookingId'], $rows);
    }
}
