<?php

namespace App\Controller;

use App\Exception\RoutingUnavailableException;
use App\Repository\TripRepository;
use App\Service\CityLocator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Données de la carte de l'accueil : les trajets à venir, chacun avec son tracé routier réel (OSRM, niveau 4).
 * Chargées en JavaScript après l'affichage de la page, pour ne jamais la ralentir.
 * Les tracés sont mis en cache 30 jours par RoutingService ; si OSRM ne répond pas, le trajet est tracé
 * en lignes droites entre ses étapes (geometry = null).
 */
final class MapController extends AbstractController
{
    private const MAX_TRIPS = 12;

    #[Route('/carte/trajets.json', name: 'app_map_routes', methods: ['GET'])]
    public function routes(TripRepository $trips, CityLocator $locator): JsonResponse
    {
        $data = [];
        foreach ($trips->findUpcoming(self::MAX_TRIPS) as $trip) {
            $stops = $trip->getStops()->getValues();
            $cities = array_map(fn ($stop) => $stop->getCity(), $stops);

            $geometry = null;
            try {
                $geometry = $locator->routeBetween($cities)['geometry'];
            } catch (RoutingUnavailableException) {
                // repli : lignes droites côté carte
            }

            $data[] = [
                'id' => $trip->getId(),
                'url' => $this->generateUrl('app_trip_show', ['id' => $trip->getId()]),
                'date' => $trip->getDepartureAt()->format('d/m'),
                'driver' => $trip->getDriver()->getFirstName(),
                'price' => array_sum(array_map(fn ($stop) => $stop->getPriceToNextCents() ?? 0, $stops)),
                'stops' => array_map(fn ($stop) => [
                    'cityId' => $stop->getCity()->getId(),
                    'name' => $stop->getCity()->getName(),
                    'time' => $stop->getDepartureAt()->format('H:i'),
                    'lat' => $stop->getCity()->getLatitude(),
                    'lon' => $stop->getCity()->getLongitude(),
                ], $stops),
                'geometry' => $geometry,
            ];
        }

        $response = $this->json($data);
        $response->setPublic();
        $response->setMaxAge(300);

        return $response;
    }
}
