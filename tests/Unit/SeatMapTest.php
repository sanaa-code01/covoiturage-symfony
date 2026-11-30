<?php

namespace App\Tests\Unit;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Enum\BookingStatus;
use App\Service\SeatMap;
use PHPUnit\Framework\TestCase;

/**
 * Décision D1 : les places se comptent par tronçon.
 * Trajet Agadir(0) → Essaouira(1) → Casablanca(2), 4 places.
 */
final class SeatMapTest extends TestCase
{
    private Trip $trip;

    protected function setUp(): void
    {
        $this->trip = (new Trip())->setSeatsOffered(4);
        foreach (['Agadir', 'Essaouira', 'Casablanca'] as $name) {
            $this->trip->addStop((new TripStop())->setCity((new City())->setName($name)));
        }
    }

    public function testLesPlacesSontCompteesParTroncon(): void
    {
        $bookings = [
            $this->booking(0, 1, 1), // Youssef : Agadir → Essaouira
            $this->booking(1, 2, 2), // Salma : Essaouira → Casablanca
            $this->booking(0, 2, 1), // Karim : trajet complet
        ];

        $occupied = SeatMap::occupiedPerSegment($bookings, 2);

        self::assertSame([0 => 2, 1 => 3], $occupied);
    }

    public function testLesPlacesLibresSontLeMinimumDesTronconsTraverses(): void
    {
        $occupied = [0 => 2, 1 => 3];

        self::assertSame(2, SeatMap::available(4, $occupied, 0, 1)); // Agadir → Essaouira
        self::assertSame(1, SeatMap::available(4, $occupied, 1, 2)); // Essaouira → Casablanca
        self::assertSame(1, SeatMap::available(4, $occupied, 0, 2)); // trajet complet
    }

    public function testUnePlaceLibereeAUneEtapeEstRevenduePourLaSuite(): void
    {
        // Voiture pleine jusqu'à Essaouira, vide ensuite.
        $occupied = SeatMap::occupiedPerSegment([$this->booking(0, 1, 4)], 2);

        self::assertSame(0, SeatMap::available(4, $occupied, 0, 1));
        self::assertSame(4, SeatMap::available(4, $occupied, 1, 2));
        self::assertSame(0, SeatMap::available(4, $occupied, 0, 2));
    }

    public function testUneReservationAnnuleeNOccupePlusDePlace(): void
    {
        $bookings = [
            $this->booking(0, 2, 3)->setStatus(BookingStatus::CANCELLED_BY_PASSENGER),
            $this->booking(0, 2, 1),
        ];

        $occupied = SeatMap::occupiedPerSegment($bookings, 2);

        self::assertSame(3, SeatMap::available(4, $occupied, 0, 2));
    }

    private function booking(int $from, int $to, int $seats): Booking
    {
        $stops = $this->trip->getStops();

        return (new Booking())
            ->setTrip($this->trip)
            ->setFromStop($stops[$from])
            ->setToStop($stops[$to])
            ->setSeats($seats);
    }
}
