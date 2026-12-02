<?php

namespace App\Tests\Integration;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Exception\BusinessRuleException;
use App\Service\TripService;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Décision D14 : un conducteur ne peut pas publier deux trajets qui se chevauchent.
 */
final class DriverScheduleTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private TripService $tripService;
    private User $driver;
    private Vehicle $vehicle;
    /** @var array<string, City> */
    private array $cities = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        (new ORMPurger($this->em))->purge();
        $this->tripService = new TripService($this->em, $this->em->getRepository(Booking::class));

        $this->driver = (new User())->setEmail('conducteur@test.ma')->setFirstName('Test')->setLastName('Conducteur')->setPassword('x');
        $this->vehicle = (new Vehicle())->setBrand('Dacia')->setModel('Logan')->setPlate('1-A-1')->setSeats(4);
        $this->driver->addVehicle($this->vehicle);
        $this->em->persist($this->driver);
        $this->em->persist($this->vehicle);
        foreach (['Agadir', 'Essaouira', 'Marrakech', 'Casablanca'] as $name) {
            $this->cities[$name] = (new City())->setName($name);
            $this->em->persist($this->cities[$name]);
        }
        $this->em->flush();

        // Trajet déjà publié : Agadir 08:00 → Casablanca 13:00, dans 3 jours
        $this->publish('Agadir', '08:00', 'Casablanca', '13:00');
    }

    public function testOverlappingTripIsRefused(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('un conducteur ne peut pas conduire deux trajets en même temps');

        // Essaouira 10:00 → Marrakech 12:30 : pendant le premier trajet
        $this->publish('Essaouira', '10:00', 'Marrakech', '12:30');
    }

    public function testTripAfterArrivalIsAccepted(): void
    {
        // Casablanca 15:00 → Marrakech 19:00 : après l'arrivée de 13:00
        $trip = $this->publish('Casablanca', '15:00', 'Marrakech', '19:00');

        self::assertNotNull($trip->getId());
        self::assertSame(2, $this->em->getRepository(Trip::class)->count([]));
    }

    public function testCancelledTripNoLongerBlocks(): void
    {
        // Le conducteur annule son trajet de 08:00 → 13:00
        $first = $this->em->getRepository(Trip::class)->findOneBy([]);
        $this->tripService->cancelByDriver($first, $this->driver);

        // Il peut donc publier un trajet à la même heure
        $trip = $this->publish('Essaouira', '10:00', 'Marrakech', '12:30');

        self::assertSame(2, $this->em->getRepository(Trip::class)->count([]));
    }

    private function publish(string $from, string $fromTime, string $to, string $toTime): Trip
    {
        $day = new \DateTimeImmutable('+3 days');

        return $this->tripService->publish($this->driver, $this->vehicle, 3, [
            ['city' => $this->cities[$from], 'departureAt' => $day->modify($fromTime), 'priceCents' => 10000],
            ['city' => $this->cities[$to], 'departureAt' => $day->modify($toTime), 'priceCents' => null],
        ]);
    }
}
