<?php

namespace App\Repository;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripStop;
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

    /**
     * Recherche : trajets publiés qui passent par $from PUIS par $to,
     * avec un départ de $from le jour demandé. Le passager peut ne faire qu'une portion.
     *
     * @return list<array{trip: Trip, from: TripStop, to: TripStop}>
     */
    public function search(City $from, City $to, \DateTimeImmutable $day): array
    {
        $rows = $this->getEntityManager()->createQuery(
            'SELECT IDENTITY(a.trip) AS tripId, a.id AS fromId, b.id AS toId
             FROM App\Entity\TripStop a
             JOIN App\Entity\TripStop b WITH b.trip = a.trip
             JOIN a.trip t
             WHERE a.city = :from
               AND b.city = :to
               AND a.position < b.position
               AND t.status = :published
               AND a.departureAt >= :start
               AND a.departureAt < :end
             ORDER BY a.departureAt ASC'
        )
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('published', TripStatus::PUBLISHED->value)
            ->setParameter('start', $day->setTime(0, 0))
            ->setParameter('end', $day->setTime(0, 0)->modify('+1 day'))
            ->getArrayResult();

        $em = $this->getEntityManager();

        return array_map(fn (array $row) => [
            'trip' => $em->find(Trip::class, $row['tripId']),
            'from' => $em->find(TripStop::class, $row['fromId']),
            'to' => $em->find(TripStop::class, $row['toId']),
        ], $rows);
    }

    /**
     * Prochains trajets publiés (page d'accueil).
     *
     * @return list<Trip>
     */
    public function findUpcoming(int $limit = 10): array
    {
        return $this->createQueryBuilder('t')
            ->join('t.stops', 's', 'WITH', 's.position = 0')
            ->where('t.status = :published')
            ->andWhere('s.departureAt > :now')
            ->setParameter('published', TripStatus::PUBLISHED->value)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.departureAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Trip> */
    public function findByDriver(User $driver): array
    {
        return $this->findBy(['driver' => $driver], ['createdAt' => 'DESC']);
    }

    /** Nombre d'annulations du conducteur, affiché sur son profil (décision D6). */
    public function countCancelledByDriver(User $driver): int
    {
        return $this->count(['driver' => $driver, 'status' => TripStatus::CANCELLED]);
    }

    public function countCompletedByDriver(User $driver): int
    {
        return $this->count(['driver' => $driver, 'status' => TripStatus::COMPLETED]);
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
            ->setParameter('published', TripStatus::PUBLISHED->value)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trajets publiés du conducteur qui se chevauchent avec la période [start, end] (décision D14).
     * Un trajet occupe le conducteur de son premier départ à son arrivée à la dernière étape.
     *
     * @return list<Trip>
     */
    public function findOverlappingForDriver(User $driver, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return $this->createQueryBuilder('t')
            ->join('t.stops', 's')
            ->where('t.driver = :driver')
            ->andWhere('t.status = :published')
            ->groupBy('t.id')
            ->having('MIN(s.departureAt) < :end AND MAX(s.departureAt) > :start')
            ->setParameter('driver', $driver)
            ->setParameter('published', TripStatus::PUBLISHED->value)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();
    }
}
