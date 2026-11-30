<?php

namespace App\Repository;

use App\Entity\Trip;
use App\Entity\User;
use App\Enum\TripStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trip>
 */
class TripRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trip::class);
    }

    /** Nombre d'annulations du conducteur, affiché sur son profil (décision D6). */
    public function countCancelledByDriver(User $driver): int
    {
        return $this->count(['driver' => $driver, 'status' => TripStatus::CANCELLED]);
    }

    /**
     * Trajets publiés dont la dernière étape est passée : à marquer comme effectués.
     *
     * @return list<Trip>
     */
    public function findArrivedButNotCompleted(\DateTimeImmutable $now): array
    {
        return $this->createQueryBuilder('t')
            ->join('t.stops', 's')
            ->where('t.status = :published')
            ->groupBy('t.id')
            ->having('MAX(s.departureAt) <= :now')
            ->setParameter('published', TripStatus::PUBLISHED)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();
    }
}
