<?php

namespace App\Service;

/**
 * Prix suggéré d'un tronçon à partir de la distance routière (décision D2).
 *
 * 0,30 DH par km et par passager : gasoil ≈ 16,5 DH/L × 6,5 L/100 km ≈ 1,07 DH/km pour la voiture,
 * partagé entre le conducteur et ~3 passagers ≈ 0,27 DH/km, arrondi à 0,30 pour les péages.
 */
final class PriceSuggester
{
    public const RATE_CENTS_PER_KM = 30;

    /** Prix en centimes, arrondi au dirham supérieur. */
    public static function suggestCents(float $km): int
    {
        if ($km <= 0) {
            return 0;
        }

        return (int) (ceil($km * self::RATE_CENTS_PER_KM / 100) * 100);
    }
}
