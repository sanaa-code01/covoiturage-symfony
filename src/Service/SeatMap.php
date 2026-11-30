<?php

namespace App\Service;

use App\Entity\Booking;

/**
 * Calcul des places par tronçon (décision D1 : revente des places par tronçon).
 *
 * Exemple, voiture de 4 places, trajet Agadir(0) → Essaouira(1) → Casablanca(2) :
 *   - Youssef 0→1 (1 place), Salma 1→2 (2 places), Karim 0→2 (1 place)
 *   - occupées : tronçon 0 = 2, tronçon 1 = 3
 *   - libres pour Agadir → Casablanca = min(4-2, 4-3) = 1
 *
 * Classe pure (sans base de données) : facile à tester unitairement.
 */
final class SeatMap
{
    /**
     * @param iterable<Booking> $bookings
     *
     * @return array<int, int> places occupées, indexées par position de tronçon
     */
    public static function occupiedPerSegment(iterable $bookings, int $segmentCount): array
    {
        $occupied = $segmentCount > 0 ? array_fill(0, $segmentCount, 0) : [];

        foreach ($bookings as $booking) {
            if (!$booking->getStatus()->occupiesSeats()) {
                continue;
            }
            $from = $booking->getFromStop()->getPosition();
            $to = $booking->getToStop()->getPosition();
            for ($segment = $from; $segment < $to; ++$segment) {
                $occupied[$segment] += $booking->getSeats();
            }
        }

        return $occupied;
    }

    /**
     * Places libres sur la portion [from, to[ : le minimum des places libres
     * de chaque tronçon traversé.
     *
     * @param array<int, int> $occupied
     */
    public static function available(int $seatsOffered, array $occupied, int $fromPosition, int $toPosition): int
    {
        $available = $seatsOffered;
        for ($segment = $fromPosition; $segment < $toPosition; ++$segment) {
            $available = min($available, $seatsOffered - ($occupied[$segment] ?? 0));
        }

        return max(0, $available);
    }
}
