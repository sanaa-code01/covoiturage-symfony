<?php

namespace App\Tests\Unit;

use App\Entity\Booking;
use App\Entity\TripStop;
use App\Service\RefundPolicy;
use PHPUnit\Framework\TestCase;

/** Décision D5 : règles d'annulation du passager. */
final class RefundPolicyTest extends TestCase
{
    public function testAnnulationLeJourDeLaReservationRembourseCentPourCent(): void
    {
        $booking = $this->booking(bookedAt: '2026-12-01 10:00', departureAt: '2026-12-05 08:00');

        self::assertTrue(RefundPolicy::canPassengerCancel($booking, new \DateTimeImmutable('2026-12-01 18:00')));
        self::assertSame(20000, RefundPolicy::passengerRefundCents($booking, new \DateTimeImmutable('2026-12-01 18:00')));
    }

    public function testAnnulationPlusTardRembourseSoixanteQuinzePourCent(): void
    {
        $booking = $this->booking(bookedAt: '2026-12-01 10:00', departureAt: '2026-12-05 08:00');

        self::assertSame(15000, RefundPolicy::passengerRefundCents($booking, new \DateTimeImmutable('2026-12-03 09:00')));
    }

    public function testAnnulationImpossibleLeJourDuTrajet(): void
    {
        $booking = $this->booking(bookedAt: '2026-12-01 10:00', departureAt: '2026-12-05 20:00');

        self::assertTrue(RefundPolicy::canPassengerCancel($booking, new \DateTimeImmutable('2026-12-04 23:59')));
        self::assertFalse(RefundPolicy::canPassengerCancel($booking, new \DateTimeImmutable('2026-12-05 00:00')));
        self::assertFalse(RefundPolicy::canPassengerCancel($booking, new \DateTimeImmutable('2026-12-06 10:00')));
    }

    public function testLeConducteurRembourseToujoursCentPourCent(): void
    {
        $booking = $this->booking(bookedAt: '2026-12-01 10:00', departureAt: '2026-12-05 08:00');

        self::assertSame(20000, RefundPolicy::driverCancellationRefundCents($booking));
    }

    private function booking(string $bookedAt, string $departureAt): Booking
    {
        return (new Booking())
            ->setFromStop((new TripStop())->setDepartureAt(new \DateTimeImmutable($departureAt)))
            ->setTotalPriceCents(20000) // 200 DH
            ->setCreatedAt(new \DateTimeImmutable($bookedAt));
    }
}
