<?php

namespace App\Enum;

enum TripStatus: string
{
    case PUBLISHED = 'published';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::PUBLISHED => 'Publié',
            self::CANCELLED => 'Annulé',
            self::COMPLETED => 'Effectué',
        };
    }
}
