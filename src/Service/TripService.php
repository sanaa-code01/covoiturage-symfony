<?php

namespace App\Service;

use App\Entity\Trip;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use App\Exception\BusinessRuleException;
use App\Repository\BookingRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class TripService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookingRepository $bookings,
    ) {
    }

    /**
     * Décision D7 : dès qu'une réservation existe, horaires et étapes sont figés.
     */
    public function assertEditable(Trip $trip): void
    {
        if (TripStatus::PUBLISHED !== $trip->getStatus()) {
            throw new BusinessRuleException('Seul un trajet publié peut être modifié.');
        }
        if ($this->bookings->countActiveForTrip($trip) > 0) {
            throw new BusinessRuleException('Ce trajet a déjà des réservations : horaires et étapes ne peuvent plus être modifiés.');
        }
    }

    /**
     * Décision D6 : le conducteur peut annuler jusqu'au départ (panne, maladie…).
     * Tous les passagers sont remboursés à 100 %, et l'annulation reste visible sur son profil.
     */
    public function cancelByDriver(Trip $trip, User $driver, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable();

        if ($trip->getDriver() !== $driver) {
            throw new BusinessRuleException('Seul le conducteur peut annuler ce trajet.');
        }
        if (TripStatus::PUBLISHED !== $trip->getStatus()) {
            throw new BusinessRuleException('Ce trajet ne peut plus être annulé.');
        }
        if ($trip->getDepartureAt() <= $now) {
            throw new BusinessRuleException('Le trajet est déjà parti.');
        }

        $this->em->wrapInTransaction(function () use ($trip, $now): void {
            // Même verrou que la réservation : aucune réservation ne peut se glisser pendant l'annulation.
            $this->em->lock($trip, LockMode::PESSIMISTIC_WRITE);

            $trip->setStatus(TripStatus::CANCELLED)->setCancelledAt($now);

            foreach ($this->bookings->findBy(['trip' => $trip, 'status' => BookingStatus::CONFIRMED]) as $booking) {
                $booking
                    ->setStatus(BookingStatus::CANCELLED_BY_DRIVER)
                    ->setRefundCents(RefundPolicy::driverCancellationRefundCents($booking))
                    ->setCancelledAt($now);
            }
        });
    }

    /** Marque un trajet arrivé comme effectué, ainsi que ses réservations confirmées. */
    public function complete(Trip $trip, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable();

        if (TripStatus::PUBLISHED !== $trip->getStatus()) {
            throw new BusinessRuleException('Seul un trajet publié peut être marqué comme effectué.');
        }
        if ($trip->getLastStop()?->getDepartureAt() > $now) {
            throw new BusinessRuleException('Le trajet n\'est pas encore arrivé.');
        }

        $trip->setStatus(TripStatus::COMPLETED);
        foreach ($this->bookings->findBy(['trip' => $trip, 'status' => BookingStatus::CONFIRMED]) as $booking) {
            $booking->setStatus(BookingStatus::COMPLETED);
        }

        $this->em->flush();
    }
}
