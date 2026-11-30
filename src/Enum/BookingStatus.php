<?php

namespace App\Enum;

enum BookingStatus: string
{
    case CONFIRMED = 'confirmed';
    case CANCELLED_BY_PASSENGER = 'cancelled_by_passenger';
    case CANCELLED_BY_DRIVER = 'cancelled_by_driver';
    case COMPLETED = 'completed';

    /** Une réservation « active » occupe des places dans la voiture. */
    public function occupiesSeats(): bool
    {
        return $this === self::CONFIRMED || $this === self::COMPLETED;
    }

    public function label(): string
    {
        return match ($this) {
            self::CONFIRMED => 'Confirmée',
            self::CANCELLED_BY_PASSENGER => 'Annulée par le passager',
            self::CANCELLED_BY_DRIVER => 'Annulée par le conducteur',
            self::COMPLETED => 'Effectuée',
        };
    }
}
