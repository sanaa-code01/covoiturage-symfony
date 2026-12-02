<?php

namespace App\Service;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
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
     * Publication d'un trajet par un conducteur.
     *
     * @param list<array{city: ?City, departureAt: ?\DateTimeImmutable, priceCents: ?int}> $stops étapes dans l'ordre
     */
    public function publish(User $driver, ?Vehicle $vehicle, int $seats, array $stops, ?string $comment = null, ?\DateTimeImmutable $now = null): Trip
    {
        $now ??= new \DateTimeImmutable();

        if (null === $vehicle || $vehicle->getOwner() !== $driver) {
            throw new BusinessRuleException('Choisissez un de vos véhicules.');
        }
        if ($seats < 1 || $seats > $vehicle->getSeats()) {
            throw new BusinessRuleException(sprintf('Le nombre de places doit être entre 1 et %d pour ce véhicule.', $vehicle->getSeats()));
        }
        if (count($stops) < 2) {
            throw new BusinessRuleException('Un trajet a au moins un départ et une arrivée.');
        }

        $previous = null;
        $cities = [];
        foreach (array_values($stops) as $i => $stop) {
            $isLast = $i === count($stops) - 1;
            if (null === $stop['city'] || null === $stop['departureAt']) {
                throw new BusinessRuleException(sprintf('Étape %d : ville et horaire obligatoires.', $i + 1));
            }
            if (in_array($stop['city'], $cities, true)) {
                throw new BusinessRuleException(sprintf('La ville %s apparaît deux fois.', $stop['city']->getName()));
            }
            if (0 === $i && $stop['departureAt'] <= $now) {
                throw new BusinessRuleException('Le départ doit être dans le futur.');
            }
            if (null !== $previous && $stop['departureAt'] <= $previous) {
                throw new BusinessRuleException(sprintf('Étape %d : l\'horaire doit être après celui de l\'étape précédente.', $i + 1));
            }
            if (!$isLast && (null === $stop['priceCents'] || $stop['priceCents'] < 0)) {
                throw new BusinessRuleException(sprintf('Étape %d : indiquez le prix du tronçon vers l\'étape suivante.', $i + 1));
            }
            $cities[] = $stop['city'];
            $previous = $stop['departureAt'];
        }

        // Décision D14 : un conducteur ne peut pas conduire deux trajets en même temps
        $start = array_values($stops)[0]['departureAt'];
        $overlapping = $this->em->getRepository(Trip::class)->findOverlappingForDriver($driver, $start, $previous);
        if ([] !== $overlapping) {
            $other = $overlapping[0];
            throw new BusinessRuleException(sprintf(
                'Vous avez déjà le trajet %s → %s le %s de %s à %s : un conducteur ne peut pas conduire deux trajets en même temps.',
                $other->getFirstStop()->getCity()->getName(),
                $other->getLastStop()->getCity()->getName(),
                $other->getFirstStop()->getDepartureAt()->format('d/m'),
                $other->getFirstStop()->getDepartureAt()->format('H:i'),
                $other->getLastStop()->getDepartureAt()->format('H:i'),
            ));
        }

        $trip = (new Trip())
            ->setDriver($driver)
            ->setVehicle($vehicle)
            ->setSeatsOffered($seats)
            ->setComment($comment ?: null);

        foreach (array_values($stops) as $i => $stop) {
            $isLast = $i === count($stops) - 1;
            $trip->addStop((new TripStop())
                ->setCity($stop['city'])
                ->setDepartureAt($stop['departureAt'])
                ->setPriceToNextCents($isLast ? null : $stop['priceCents']));
        }

        $this->em->persist($trip);
        $this->em->flush();

        return $trip;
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
