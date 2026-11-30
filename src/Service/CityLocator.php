<?php

namespace App\Service;

use App\Entity\City;
use App\Exception\RoutingUnavailableException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Fait le lien entre nos villes et les services de cartographie :
 * géocode une ville au besoin (une seule fois, puis on garde les coordonnées en base)
 * et calcule l'itinéraire d'une liste de villes.
 */
final class CityLocator
{
    public function __construct(
        private readonly RoutingService $routing,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** @return bool vrai si la ville a des coordonnées après l'appel */
    public function ensureCoordinates(City $city): bool
    {
        if ($city->hasCoordinates()) {
            return true;
        }

        $position = $this->routing->geocode($city->getName());
        if (null === $position) {
            return false;
        }

        $city->setLatitude($position['lat'])->setLongitude($position['lon']);
        $this->em->flush();

        return true;
    }

    /**
     * @param list<City> $cities dans l'ordre du trajet
     *
     * @return array{legsKm: list<float>, totalKm: float, geometry: list<array{0: float, 1: float}>}
     */
    public function routeBetween(array $cities): array
    {
        foreach ($cities as $city) {
            if (!$this->ensureCoordinates($city)) {
                throw new RoutingUnavailableException(sprintf('Ville introuvable sur la carte : %s.', $city->getName()));
            }
        }

        return $this->routing->route(array_map(
            fn (City $c) => ['lat' => $c->getLatitude(), 'lon' => $c->getLongitude()],
            $cities,
        ));
    }
}
