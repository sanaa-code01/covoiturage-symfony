<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\User;
use App\Enum\BookingStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    /** Statuts qui occupent des places (valeurs SQL). */
    private const ACTIVE_STATUSES = [BookingStatus::CONFIRMED->value, BookingStatus::COMPLETED->value];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * Réservations qui occupent des places, relues en base (et non depuis la collection
     * en mémoire, qui pourrait être périmée si une autre requête vient de réserver).
     *
     * @return list<Booking>
     */
    public function findActiveForTrip(Trip $trip): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('f', 't')
            ->join('b.fromStop', 'f')
            ->join('b.toStop', 't')
            ->where('b.trip = :trip')
            ->andWhere('b.status IN (:statuses)')
            ->setParameter('trip', $trip)
            ->setParameter('statuses', self::ACTIVE_STATUSES)
            ->getQuery()
            ->getResult();
    }

    public function countActiveForTrip(Trip $trip): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.trip = :trip')
            ->andWhere('b.status IN (:statuses)')
            ->setParameter('trip', $trip)
            ->setParameter('statuses', self::ACTIVE_STATUSES)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<Booking> réservations d'un passager, les plus récentes d'abord */
    public function findForPassenger(User $passenger): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('t', 'f', 'ts')
            ->join('b.trip', 't')
            ->join('b.fromStop', 'f')
            ->join('b.toStop', 'ts')
            ->where('b.passenger = :passenger')
            ->setParameter('passenger', $passenger)
            ->orderBy('f.departureAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
