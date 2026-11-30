<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use App\Exception\BusinessRuleException;
use App\Repository\BookingRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class BookingService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookingRepository $bookings,
    ) {
    }

    public function availableSeats(Trip $trip, TripStop $from, TripStop $to): int
    {
        $occupied = SeatMap::occupiedPerSegment(
            $this->bookings->findActiveForTrip($trip),
            $trip->getSegmentCount(),
        );

        return SeatMap::available($trip->getSeatsOffered(), $occupied, $from->getPosition(), $to->getPosition());
    }

    /** Prix d'une place sur la portion = somme des prix des tronçons traversés (décision D2). */
    public function pricePerSeatCents(Trip $trip, TripStop $from, TripStop $to): int
    {
        $price = 0;
        foreach ($trip->getStops() as $stop) {
            if ($stop->getPosition() >= $from->getPosition() && $stop->getPosition() < $to->getPosition()) {
                $price += $stop->getPriceToNextCents() ?? 0;
            }
        }

        return $price;
    }

    /**
     * Réserve une portion de trajet.
     *
     * Contre la surréservation : tout se passe dans une transaction qui pose un verrou
     * exclusif sur la ligne du trajet (SELECT … FOR UPDATE). Si deux passagers réservent
     * au même moment, le second attend la fin du premier, puis recompte les places.
     */
    public function book(Trip $trip, User $passenger, TripStop $from, TripStop $to, int $seats, ?\DateTimeImmutable $now = null): Booking
    {
        $now ??= new \DateTimeImmutable();

        return $this->em->wrapInTransaction(function () use ($trip, $passenger, $from, $to, $seats, $now): Booking {
            $this->em->lock($trip, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($trip);

            if (TripStatus::PUBLISHED !== $trip->getStatus()) {
                throw new BusinessRuleException('Ce trajet n\'est plus ouvert à la réservation.');
            }
            if ($trip->getDriver() === $passenger) {
                throw new BusinessRuleException('Vous ne pouvez pas réserver votre propre trajet.');
            }
            if ($from->getTrip() !== $trip || $to->getTrip() !== $trip || $from->getPosition() >= $to->getPosition()) {
                throw new BusinessRuleException('Portion de trajet invalide.');
            }
            if ($from->getDepartureAt() <= $now) {
                throw new BusinessRuleException('Ce départ est déjà passé.');
            }
            if ($seats < 1) {
                throw new BusinessRuleException('Il faut réserver au moins une place.');
            }

            $available = $this->availableSeats($trip, $from, $to);
            if ($seats > $available) {
                throw new BusinessRuleException(sprintf('Il ne reste que %d place(s) sur cette portion.', $available));
            }

            $booking = (new Booking())
                ->setTrip($trip)
                ->setPassenger($passenger)
                ->setFromStop($from)
                ->setToStop($to)
                ->setSeats($seats)
                ->setTotalPriceCents($this->pricePerSeatCents($trip, $from, $to) * $seats)
                ->setPaidAt($now) // paiement simulé : accepté immédiatement
                ->setCreatedAt($now);

            $this->em->persist($booking);

            return $booking;
        });
    }

    public function cancelByPassenger(Booking $booking, User $passenger, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable();

        if ($booking->getPassenger() !== $passenger) {
            throw new BusinessRuleException('Cette réservation ne vous appartient pas.');
        }
        if (BookingStatus::CONFIRMED !== $booking->getStatus()) {
            throw new BusinessRuleException('Cette réservation ne peut plus être annulée.');
        }
        if (!RefundPolicy::canPassengerCancel($booking, $now)) {
            throw new BusinessRuleException('Une réservation ne peut plus être annulée le jour du trajet.');
        }

        $booking
            ->setStatus(BookingStatus::CANCELLED_BY_PASSENGER)
            ->setRefundCents(RefundPolicy::passengerRefundCents($booking, $now))
            ->setCancelledAt($now);

        $this->em->flush();
    }
}
