<?php

namespace App\Tests\Integration;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use App\Exception\BusinessRuleException;
use App\Service\BookingService;
use App\Service\ReviewService;
use App\Service\TripService;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Règles métier testées contre une vraie base MySQL (base covoiturage_test).
 * Chaque test repart d'une base vide.
 */
final class BusinessRulesTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private BookingService $bookingService;
    private TripService $tripService;
    private ReviewService $reviewService;
    private User $driver;
    private User $passenger;
    private User $otherPassenger;
    private Trip $trip;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        // Ces services ne sont encore utilisés par aucun contrôleur : Symfony les retire du conteneur.
        // On les construit donc directement avec leurs dépendances.
        $bookings = $this->em->getRepository(Booking::class);
        $this->bookingService = new BookingService($this->em, $bookings);
        $this->tripService = new TripService($this->em, $bookings);
        $this->reviewService = new ReviewService($this->em, $this->em->getRepository(Review::class));

        (new ORMPurger($this->em))->purge();

        $this->driver = $this->user('conducteur@test.ma');
        $this->passenger = $this->user('passager@test.ma');
        $this->otherPassenger = $this->user('passager2@test.ma');

        // Agadir(0) → Essaouira(1) → Casablanca(2), 3 places, dans 3 jours
        $this->trip = $this->trip(3, new \DateTimeImmutable('+3 days 08:00'));
    }

    // --- Réservation et places par tronçon ---------------------------------

    public function testUneReservationCalculeLePrixDeLaPortion(): void
    {
        $booking = $this->book($this->passenger, 0, 2, 2);

        // (100 + 200 DH) × 2 places
        self::assertSame(60000, $booking->getTotalPriceCents());
        self::assertSame(BookingStatus::CONFIRMED, $booking->getStatus());
    }

    public function testAucuneSurreservationSurUnTroncon(): void
    {
        $this->book($this->passenger, 0, 2, 2);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Il ne reste que 1 place(s)');
        $this->book($this->otherPassenger, 1, 2, 2);
    }

    public function testUnePlaceLibereeAUneEtapeEstRevendue(): void
    {
        $this->book($this->passenger, 0, 1, 3); // voiture pleine jusqu'à Essaouira

        $booking = $this->book($this->otherPassenger, 1, 2, 3); // places revendues pour la suite

        self::assertSame(3, $booking->getSeats());
    }

    public function testOnNePeutPasReserverSonPropreTrajet(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->book($this->driver, 0, 2, 1);
    }

    public function testOnNePeutPasReserverUnTrajetAnnule(): void
    {
        $this->tripService->cancelByDriver($this->trip, $this->driver);

        $this->expectException(BusinessRuleException::class);
        $this->book($this->passenger, 0, 2, 1);
    }

    public function testOnNePeutPasReserverUnDepartPasse(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Ce départ est déjà passé.');
        $this->book($this->passenger, 0, 2, 1, new \DateTimeImmutable('+5 days'));
    }


    public function testOnNePeutPasReserverZeroPlace(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Il faut réserver au moins une place.');
        $this->book($this->passenger, 0, 2, 0);
    }

    public function testPortionALEnversRefusee(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Portion de trajet invalide.');
        $this->book($this->passenger, 2, 0, 1);
    }


    public function testUnAutrePassagerNePeutPasAnnulerMaReservation(): void
    {
        $booking = $this->book($this->passenger, 0, 2, 1);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Cette réservation ne vous appartient pas.');
        $this->bookingService->cancelByPassenger($booking, $this->otherPassenger);
    }

    public function testLeConducteurNePeutPasAnnulerUnTrajetParti(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Le trajet est déjà parti.');
        $this->tripService->cancelByDriver($this->trip, $this->driver, new \DateTimeImmutable('+4 days'));
    }

    public function testAnnulationPassagerImpossibleLeJourDuTrajet(): void
    {
        $booking = $this->book($this->passenger, 0, 2, 1);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Une réservation ne peut plus être annulée le jour du trajet.');
        $this->bookingService->cancelByPassenger($booking, $this->passenger, new \DateTimeImmutable('+3 days 07:00'));
    }
    /**
     * Deux réservations simultanées : on simule une autre transaction qui tient déjà
     * le verrou du trajet. Notre réservation doit attendre ce verrou (ici jusqu'au timeout),
     * ce qui prouve qu'elle ne peut pas compter les places en même temps qu'une autre.
     */
    public function testLaReservationAttendLeVerrouDuTrajet(): void
    {
        // Une seconde connexion MySQL, indépendante de celle de l'EntityManager
        $main = $this->em->getConnection();
        $otherConnection = new Connection($main->getParams(), $main->getDriver(), $main->getConfiguration());
        $otherConnection->beginTransaction();
        $otherConnection->executeQuery('SELECT id FROM trip WHERE id = ? FOR UPDATE', [$this->trip->getId()]);

        $this->em->getConnection()->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            $this->book($this->passenger, 0, 2, 1);
            self::fail('La réservation aurait dû attendre le verrou du trajet.');
        } catch (LockWaitTimeoutException) {
            $this->addToAssertionCount(1);
        } finally {
            $otherConnection->rollBack();
            $otherConnection->close();
        }
    }

    // --- Annulations --------------------------------------------------------

    public function testAnnulationPassagerPlusTardRembourseSoixanteQuinzePourCent(): void
    {
        $booking = $this->book($this->passenger, 0, 2, 1, new \DateTimeImmutable('-1 day'));

        $this->bookingService->cancelByPassenger($booking, $this->passenger);

        self::assertSame(BookingStatus::CANCELLED_BY_PASSENGER, $booking->getStatus());
        self::assertSame(22500, $booking->getRefundCents()); // 75 % de 300 DH
        self::assertSame(3, $this->bookingService->availableSeats($this->trip, $this->stop(0), $this->stop(2)));
    }

    public function testAnnulationConducteurRembourseToutLeMonde(): void
    {
        $b1 = $this->book($this->passenger, 0, 1, 1);
        $b2 = $this->book($this->otherPassenger, 1, 2, 2);

        $this->tripService->cancelByDriver($this->trip, $this->driver);

        self::assertSame(TripStatus::CANCELLED, $this->trip->getStatus());
        foreach ([$b1, $b2] as $booking) {
            self::assertSame(BookingStatus::CANCELLED_BY_DRIVER, $booking->getStatus());
            self::assertSame($booking->getTotalPriceCents(), $booking->getRefundCents());
        }
    }

    public function testUnTrajetReserveNePeutPlusEtreModifie(): void
    {
        $this->tripService->assertEditable($this->trip); // aucune réservation : modifiable

        $this->book($this->passenger, 0, 1, 1);

        $this->expectException(BusinessRuleException::class);
        $this->tripService->assertEditable($this->trip);
    }

    // --- Avis ---------------------------------------------------------------

    public function testAvisImpossibleAvantLeTrajet(): void
    {
        $booking = $this->book($this->passenger, 0, 2, 1);

        $this->expectException(BusinessRuleException::class);
        $this->reviewService->leaveReview($booking, $this->passenger, 5, null);
    }

    public function testLePassagerNoteLeConducteurApresLeTrajetUneSeuleFois(): void
    {
        $booking = $this->completedBooking();

        $review = $this->reviewService->leaveReview($booking, $this->passenger, 4, 'Bon trajet');
        self::assertSame($this->driver, $review->getTarget());

        $this->expectException(BusinessRuleException::class);
        $this->reviewService->leaveReview($booking, $this->passenger, 5, null);
    }

    public function testLeConducteurNeNotePasLePassager(): void
    {
        $booking = $this->completedBooking();

        $this->expectException(BusinessRuleException::class);
        $this->reviewService->leaveReview($booking, $this->driver, 5, null);
    }

    public function testUneNoteHorsDeUnACinqEstRefusee(): void
    {
        $booking = $this->completedBooking();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('La note doit être comprise entre 1 et 5.');
        $this->reviewService->leaveReview($booking, $this->passenger, 6, null);
    }

    public function testAvisRefuseApresQuatorzeJours(): void
    {
        $booking = $this->completedBooking();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Le délai de 14 jours pour laisser un avis est dépassé.');
        $this->reviewService->leaveReview($booking, $this->passenger, 5, null, new \DateTimeImmutable('+25 days'));
    }
    // --- Outils -------------------------------------------------------------

    private function book(User $passenger, int $from, int $to, int $seats, ?\DateTimeImmutable $now = null): Booking
    {
        return $this->bookingService->book($this->trip, $passenger, $this->stop($from), $this->stop($to), $seats, $now);
    }

    private function stop(int $position): TripStop
    {
        return $this->trip->getStops()[$position];
    }

    private function completedBooking(): Booking
    {
        $booking = $this->book($this->passenger, 0, 2, 1);
        $this->tripService->complete($this->trip, new \DateTimeImmutable('+4 days'));

        return $booking;
    }

    private function user(string $email): User
    {
        $user = (new User())->setEmail($email)->setFirstName('Test')->setLastName($email)->setPassword('x');
        $this->em->persist($user);

        return $user;
    }

    private function trip(int $seats, \DateTimeImmutable $departure): Trip
    {
        $vehicle = (new Vehicle())->setBrand('Dacia')->setModel('Logan')->setPlate('1-A-1')->setSeats(4);
        $this->driver->addVehicle($vehicle);
        $this->em->persist($vehicle);

        $trip = (new Trip())->setDriver($this->driver)->setVehicle($vehicle)->setSeatsOffered($seats);
        foreach ([['Agadir', 0, 10000], ['Essaouira', 150, 20000], ['Casablanca', 300, null]] as [$name, $minutes, $price]) {
            $city = (new City())->setName($name);
            $this->em->persist($city);
            $trip->addStop((new TripStop())
                ->setCity($city)
                ->setDepartureAt($departure->modify("+$minutes minutes"))
                ->setPriceToNextCents($price));
        }
        $this->em->persist($trip);
        $this->em->flush();

        return $trip;
    }
}
