<?php

namespace App\Tests\Functional;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests fonctionnels : un vrai navigateur simulé (KernelBrowser) sur l'application,
 * avec la base MySQL de test vidée avant chaque test.
 *
 * Aucun de ces tests n'appelle OpenStreetMap : les pages testées n'utilisent pas le géocodage.
 */
abstract class AppWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        (new ORMPurger($this->em))->purge();
    }

    protected function createUser(string $email, array $roles = []): User
    {
        $user = (new User())->setEmail($email)->setFirstName('Test')->setLastName('Utilisateur')->setPassword('x')->setRoles($roles);
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /** Agadir → Essaouira → Casablanca, dans 3 jours : 100 DH puis 200 DH. */
    protected function createTrip(User $driver, int $seats = 3): Trip
    {
        $vehicle = (new Vehicle())->setBrand('Dacia')->setModel('Logan')->setPlate('1-A-1')->setSeats(4);
        $driver->addVehicle($vehicle);
        $this->em->persist($vehicle);

        $departure = new \DateTimeImmutable('+3 days 08:00');
        $trip = (new Trip())->setDriver($driver)->setVehicle($vehicle)->setSeatsOffered($seats);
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
