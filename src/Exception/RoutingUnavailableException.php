<?php

namespace App\Exception;

/**
 * Le service de géocodage (Nominatim) ou d'itinéraire (OSRM) ne répond pas ou renvoie une erreur.
 * L'application doit continuer à fonctionner sans ces données (prix saisis à la main, carte sans tracé).
 */
class RoutingUnavailableException extends \RuntimeException
{
}
