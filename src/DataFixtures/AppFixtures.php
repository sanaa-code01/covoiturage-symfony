<?php

namespace App\DataFixtures;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : villes marocaines, conducteurs, passagers,
 * trajets avec étapes (passés, à venir, annulé), réservations partielles et avis
 * (seuls les passagers notent les conducteurs : décision D4).
 *
 * Tous les comptes ont le mot de passe : password
 */
class AppFixtures extends Fixture
{
    /**
     * Tarif de démonstration : 0,30 DH par km et par passager (en centimes).
     * Gasoil ≈ 16,5 DH/L × 6,5 L/100 km ≈ 1,07 DH/km pour la voiture,
     * partagé entre le conducteur et ~3 passagers ≈ 0,27 DH/km, arrondi à 0,30 pour les péages.
     */
    private const RATE_CENTS_PER_KM = 30;

    /** Nom => [latitude, longitude] */
    private const CITIES = [
        'Agadir' => [30.4278, -9.5981],
        'Tiznit' => [29.6974, -9.7316],
        'Taroudant' => [30.4703, -8.8770],
        'Essaouira' => [31.5085, -9.7595],
        'Marrakech' => [31.6295, -7.9811],
        'El Jadida' => [33.2316, -8.5007],
        'Casablanca' => [33.5731, -7.5898],
        'Rabat' => [34.0209, -6.8416],
        'Kénitra' => [34.2610, -6.5802],
        'Meknès' => [33.8935, -5.5473],
        'Fès' => [34.0181, -5.0078],
        'Tanger' => [35.7595, -5.8340],
    ];

    /** @var array<string, City> */
    private array $cities = [];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::CITIES as $name => [$lat, $lng]) {
            $city = (new City())->setName($name)->setLatitude($lat)->setLongitude($lng);
            $manager->persist($city);
            $this->cities[$name] = $city;
        }

        // --- Comptes ---------------------------------------------------------
        $admin = $this->user($manager, 'admin@covoiturage.ma', 'Admin', 'Plateforme', ['ROLE_ADMIN']);

        $youssef = $this->user($manager, 'youssef@demo.ma', 'Youssef', 'Amrani');
        $salma = $this->user($manager, 'salma@demo.ma', 'Salma', 'Bennani');
        $karim = $this->user($manager, 'karim@demo.ma', 'Karim', 'El Idrissi');
        $nadia = $this->user($manager, 'nadia@demo.ma', 'Nadia', 'Ouazzani');
        $hamza = $this->user($manager, 'hamza@demo.ma', 'Hamza', 'Tazi');

        $imane = $this->user($manager, 'imane@demo.ma', 'Imane', 'Chraibi');
        $omar = $this->user($manager, 'omar@demo.ma', 'Omar', 'Berrada');
        $khadija = $this->user($manager, 'khadija@demo.ma', 'Khadija', 'Alaoui');
        $mehdi = $this->user($manager, 'mehdi@demo.ma', 'Mehdi', 'Lahlou');
        $sara = $this->user($manager, 'sara@demo.ma', 'Sara', 'Fassi');
        $ayoub = $this->user($manager, 'ayoub@demo.ma', 'Ayoub', 'Naciri');

        // --- Véhicules -------------------------------------------------------
        $vYoussef = $this->vehicle($manager, $youssef, 'Dacia', 'Logan', 'Blanc', '12345-A-1', 4);
        $vSalma = $this->vehicle($manager, $salma, 'Peugeot', '208', 'Gris', '45821-B-6', 4);
        $vKarim = $this->vehicle($manager, $karim, 'Renault', 'Clio', 'Rouge', '78452-H-33', 4);
        $vNadia = $this->vehicle($manager, $nadia, 'Dacia', 'Lodgy', 'Noir', '96314-D-1', 6);
        $vHamza = $this->vehicle($manager, $hamza, 'Hyundai', 'Accent', 'Bleu', '33017-A-48', 4);

        $now = new \DateTimeImmutable('today 08:00');

        // --- Trajets à venir -------------------------------------------------
        // 1. Agadir → Essaouira → Casablanca (côte)
        $t1 = $this->trip($manager, $youssef, $vYoussef, 3, $now->modify('+2 days'), [
            ['Agadir', 0, 175],
            ['Essaouira', 150, 350],
            ['Casablanca', 300, null],
        ]);
        $this->booking($manager, $t1, $imane, 0, 1, 1);      // Agadir → Essaouira
        $this->booking($manager, $t1, $omar, 1, 2, 2);       // Essaouira → Casablanca
        $this->booking($manager, $t1, $khadija, 0, 2, 1);    // trajet complet

        // 2. Agadir → Marrakech → Casablanca (autoroute)
        $t2 = $this->trip($manager, $salma, $vSalma, 3, $now->modify('+3 days')->setTime(7, 0), [
            ['Agadir', 0, 250],
            ['Marrakech', 180, 240],
            ['Casablanca', 330, null],
        ]);
        $this->booking($manager, $t2, $mehdi, 0, 2, 1);
        $this->booking($manager, $t2, $sara, 1, 2, 1);
        // Annulée après le jour de la réservation : remboursement 75 % (décision D5)
        $late = $this->booking($manager, $t2, $ayoub, 0, 1, 1, BookingStatus::CANCELLED_BY_PASSENGER);
        $late->setCreatedAt(new \DateTimeImmutable("-2 days"))
            ->setRefundCents(intdiv($late->getTotalPriceCents() * 75, 100));

        // 3. Rabat → Casablanca → Marrakech → Agadir
        $t3 = $this->trip($manager, $karim, $vKarim, 3, $now->modify('+4 days')->setTime(6, 30), [
            ['Rabat', 0, 90],
            ['Casablanca', 75, 240],
            ['Marrakech', 255, 250],
            ['Agadir', 435, null],
        ]);
        $this->booking($manager, $t3, $omar, 0, 1, 1);       // Rabat → Casa
        $this->booking($manager, $t3, $imane, 1, 3, 2);      // Casa → Agadir
        $this->booking($manager, $t3, $sara, 2, 3, 1);       // Marrakech → Agadir

        // 4. Fès → Meknès → Tanger
        $t4 = $this->trip($manager, $nadia, $vNadia, 5, $now->modify('+5 days')->setTime(9, 0), [
            ['Fès', 0, 60],
            ['Meknès', 50, 260],
            ['Tanger', 230, null],
        ]);
        $this->booking($manager, $t4, $mehdi, 0, 2, 2);
        $this->booking($manager, $t4, $khadija, 1, 2, 1);

        // 5. Tiznit → Agadir → Marrakech
        $t5 = $this->trip($manager, $hamza, $vHamza, 3, $now->modify('+1 day')->setTime(8, 30), [
            ['Tiznit', 0, 95],
            ['Agadir', 75, 250],
            ['Marrakech', 255, null],
        ]);
        $this->booking($manager, $t5, $ayoub, 1, 2, 1);

        // 6. Casablanca → Rabat → Kénitra → Tanger (sans réservation)
        $this->trip($manager, $nadia, $vNadia, 4, $now->modify('+7 days')->setTime(14, 0), [
            ['Casablanca', 0, 90],
            ['Rabat', 75, 45],
            ['Kénitra', 115, 205],
            ['Tanger', 280, null],
        ]);

        // 7. Trajet annulé par le conducteur : Taroudant → Agadir
        $t7 = $this->trip($manager, $youssef, $vYoussef, 3, $now->modify('+6 days')->setTime(17, 0), [
            ['Taroudant', 0, 85],
            ['Agadir', 70, null],
        ]);
        $t7->setStatus(TripStatus::CANCELLED)->setCancelledAt(new \DateTimeImmutable());
        $this->booking($manager, $t7, $sara, 0, 1, 1, BookingStatus::CANCELLED_BY_DRIVER, refundAll: true);

        // --- Trajets passés (effectués) avec avis ---------------------------
        // 8. Agadir → Marrakech, il y a 10 jours
        $t8 = $this->trip($manager, $salma, $vSalma, 3, $now->modify('-10 days')->setTime(10, 0), [
            ['Agadir', 0, 250],
            ['Marrakech', 180, null],
        ]);
        $t8->setStatus(TripStatus::COMPLETED);
        $b81 = $this->booking($manager, $t8, $imane, 0, 1, 1, BookingStatus::COMPLETED);
        $b82 = $this->booking($manager, $t8, $omar, 0, 1, 2, BookingStatus::COMPLETED);
        $this->review($manager, $b81, $imane, $salma, 5, 'Conductrice ponctuelle et prudente, je recommande.');
        $this->review($manager, $b82, $omar, $salma, 4, 'Bon trajet, petite attente au départ.');

        // 9. Marrakech → Casablanca → Rabat, il y a 5 jours
        $t9 = $this->trip($manager, $karim, $vKarim, 3, $now->modify('-5 days')->setTime(15, 0), [
            ['Marrakech', 0, 240],
            ['Casablanca', 165, 90],
            ['Rabat', 245, null],
        ]);
        $t9->setStatus(TripStatus::COMPLETED);
        $b91 = $this->booking($manager, $t9, $mehdi, 0, 1, 1, BookingStatus::COMPLETED);
        $b92 = $this->booking($manager, $t9, $khadija, 1, 2, 1, BookingStatus::COMPLETED);
        $this->review($manager, $b91, $mehdi, $karim, 3, 'Conduite un peu rapide sur l\'autoroute.');
        $this->review($manager, $b92, $khadija, $karim, 5, 'Très sympa, voiture propre.');

        $manager->flush();
    }

    /** @param list<string> $roles */
    private function user(ObjectManager $manager, string $email, string $first, string $last, array $roles = []): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setFirstName($first)
            ->setLastName($last)
            ->setPhone('06'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT))
            ->setRoles($roles);
        $user->setPassword($this->hasher->hashPassword($user, 'password'));
        $manager->persist($user);

        return $user;
    }

    private function vehicle(ObjectManager $manager, User $owner, string $brand, string $model, string $color, string $plate, int $seats): Vehicle
    {
        $vehicle = (new Vehicle())
            ->setBrand($brand)->setModel($model)->setColor($color)->setPlate($plate)->setSeats($seats);
        $owner->addVehicle($vehicle);
        $manager->persist($vehicle);

        return $vehicle;
    }

    /**
     * @param list<array{0: string, 1: int, 2: ?int}> $stops [ville, minutes après le départ, km vers l'étape suivante]
     */
    private function trip(ObjectManager $manager, User $driver, Vehicle $vehicle, int $seats, \DateTimeImmutable $departure, array $stops): Trip
    {
        $trip = (new Trip())->setDriver($driver)->setVehicle($vehicle)->setSeatsOffered($seats);

        foreach ($stops as [$cityName, $minutes, $kmToNext]) {
            $stop = (new TripStop())
                ->setCity($this->cities[$cityName])
                ->setDepartureAt($departure->modify(sprintf('+%d minutes', $minutes)))
                ->setDistanceKmToNext(null === $kmToNext ? null : (float) $kmToNext)
                ->setPriceToNextCents(null === $kmToNext ? null : $this->suggestPriceCents($kmToNext));
            $trip->addStop($stop);
        }

        $manager->persist($trip);

        return $trip;
    }

    /** Prix suggéré arrondi au dirham supérieur. */
    private function suggestPriceCents(int $km): int
    {
        return (int) (ceil($km * self::RATE_CENTS_PER_KM / 100) * 100);
    }

    private function booking(
        ObjectManager $manager,
        Trip $trip,
        User $passenger,
        int $fromPosition,
        int $toPosition,
        int $seats,
        BookingStatus $status = BookingStatus::CONFIRMED,
        bool $refundAll = false,
    ): Booking {
        $stops = $trip->getStops();
        $pricePerSeat = 0;
        for ($i = $fromPosition; $i < $toPosition; ++$i) {
            $pricePerSeat += $stops[$i]->getPriceToNextCents();
        }

        $booking = (new Booking())
            ->setTrip($trip)
            ->setPassenger($passenger)
            ->setFromStop($stops[$fromPosition])
            ->setToStop($stops[$toPosition])
            ->setSeats($seats)
            ->setTotalPriceCents($pricePerSeat * $seats)
            ->setStatus($status)
            ->setPaidAt(new \DateTimeImmutable('-1 day'));

        if (BookingStatus::CANCELLED_BY_PASSENGER === $status || BookingStatus::CANCELLED_BY_DRIVER === $status) {
            $booking->setCancelledAt(new \DateTimeImmutable())
                ->setRefundCents($refundAll ? $booking->getTotalPriceCents() : 0);
        }

        $manager->persist($booking);

        return $booking;
    }

    private function review(ObjectManager $manager, Booking $booking, User $author, User $target, int $rating, ?string $comment): void
    {
        $review = (new Review())
            ->setBooking($booking)->setAuthor($author)->setTarget($target)
            ->setRating($rating)->setComment($comment);
        $manager->persist($review);
    }
}
