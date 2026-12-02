<?php

namespace App\Controller;

use App\Entity\Trip;
use App\Repository\CityRepository;
use App\Repository\TripRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /**
     * Accueil : recherche par départ, arrivée et date, carte du réseau, liste des prochains départs
     * et liaisons les plus proposées.
     */
    #[Route('/', name: 'app_home')]
    public function index(Request $request, CityRepository $cities, TripRepository $trips): Response
    {
        $fromId = $request->query->getInt('from');
        $toId = $request->query->getInt('to');
        $date = $request->query->getString('date');

        $results = null;
        if ($fromId && $toId && $date) {
            $from = $cities->find($fromId);
            $to = $cities->find($toId);
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($from && $to && $day) {
                $results = $trips->search($from, $to, $day);
            } else {
                $this->addFlash('warning', 'Recherche invalide.');
            }
        }

        $allCities = $cities->findAllOrdered();
        $upcoming = $trips->findUpcoming(30);

        return $this->render('home/index.html.twig', [
            'cities' => $allCities,
            'results' => $results,
            'upcoming' => null === $results ? \array_slice($upcoming, 0, 8) : [],
            'example' => $this->exampleTrip($upcoming),
            'links' => $this->links($upcoming),
            'mapCities' => $this->mapCities($allCities),
            'search' => ['from' => $fromId, 'to' => $toId, 'date' => $date ?: (new \DateTimeImmutable('+1 day'))->format('Y-m-d')],
        ]);
    }

    /** Un trajet avec étapes, pour illustrer le prix d'une portion. */
    private function exampleTrip(array $upcoming): ?Trip
    {
        foreach ($upcoming as $trip) {
            if ($trip->getStops()->count() > 2) {
                return $trip;
            }
        }

        return null;
    }

    /**
     * Les liaisons proposées (ville de départ → ville d'arrivée de chaque trajet à venir) :
     * nombre de trajets, prix le plus bas pour le trajet complet, date du prochain départ.
     *
     * @param list<Trip> $upcoming
     *
     * @return list<array{from: \App\Entity\City, to: \App\Entity\City, count: int, minPrice: int, next: \DateTimeImmutable}>
     */
    private function links(array $upcoming): array
    {
        $links = [];
        foreach ($upcoming as $trip) {
            $from = $trip->getFirstStop()->getCity();
            $to = $trip->getLastStop()->getCity();
            $price = array_sum(array_map(fn ($stop) => $stop->getPriceToNextCents() ?? 0, $trip->getStops()->getValues()));
            $key = $from->getId().'-'.$to->getId();

            $links[$key] ??= ['from' => $from, 'to' => $to, 'count' => 0, 'minPrice' => $price, 'next' => $trip->getDepartureAt()];
            ++$links[$key]['count'];
            $links[$key]['minPrice'] = min($links[$key]['minPrice'], $price);
            $links[$key]['next'] = min($links[$key]['next'], $trip->getDepartureAt());
        }

        usort($links, fn ($a, $b) => [$b['count'], $a['next']] <=> [$a['count'], $b['next']]);

        return \array_slice($links, 0, 6);
    }

    /** Villes de la carte (coordonnées GPS réelles). Les tracés des trajets arrivent par /carte/trajets.json. */
    private function mapCities(array $allCities): array
    {
        return array_values(array_map(fn ($city) => [
            'id' => $city->getId(),
            'name' => $city->getName(),
            'lat' => $city->getLatitude(),
            'lon' => $city->getLongitude(),
        ], array_filter($allCities, fn ($city) => $city->hasCoordinates())));
    }
}
