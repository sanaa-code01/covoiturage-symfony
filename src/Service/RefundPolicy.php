<?php

namespace App\Service;

use App\Entity\Booking;

/**
 * Règles d'annulation (décisions D5 et D6).
 *
 * Passager :
 *   - annulation le jour même de la réservation → remboursement 100 % (délai de réflexion)
 *   - annulation plus tard, mais avant le jour du trajet → remboursement 75 % (25 % retenus)
 *   - le jour du trajet (ou après) → annulation impossible
 *
 * Conducteur : remboursement 100 % de tous les passagers.
 */
final class RefundPolicy
{
    public const LATE_REFUND_PERCENT = 75;

    public static function canPassengerCancel(Booking $booking, \DateTimeImmutable $now): bool
    {
        $tripDay = $booking->getFromStop()->getDepartureAt()->setTime(0, 0);

        return $now < $tripDay;
    }

    public static function passengerRefundCents(Booking $booking, \DateTimeImmutable $now): int
    {
        $bookedToday = $booking->getCreatedAt()->format('Y-m-d') === $now->format('Y-m-d');

        if ($bookedToday) {
            return $booking->getTotalPriceCents();
        }

        return intdiv($booking->getTotalPriceCents() * self::LATE_REFUND_PERCENT, 100);
    }

    public static function driverCancellationRefundCents(Booking $booking): int
    {
        return $booking->getTotalPriceCents();
    }
}
