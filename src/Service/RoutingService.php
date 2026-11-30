<?php

namespace App\Service;

use App\Exception\RoutingUnavailableException;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Accès aux services OpenStreetMap gratuits :
 *  - Nominatim : nom de ville → coordonnées GPS ;
 *  - OSRM : coordonnées → distance routière réelle et tracé.
 *
 * Respect des conditions d'utilisation (voir docs/DECISIONS.md, D9) :
 *  - un User-Agent qui identifie l'application (exigé par Nominatim) ;
 *  - mise en cache des réponses (une ville n'est géocodée qu'une fois, un itinéraire n'est calculé qu'une fois) ;
 *  - au plus 1 requête/seconde vers Nominatim (la commande de géocodage par lot attend entre deux appels) ;
 *  - aucun appel automatique en masse : uniquement à la demande du conducteur.
 */
final class RoutingService
{
    public const USER_AGENT = 'CovoiturageMaroc/1.0 (projet PFE ; +https://github.com/sanaa-code01/covoiturage-symfony)';
    private const NOMINATIM_URL = 'https://nominatim.openstreetmap.org/search';
    private const OSRM_URL = 'https://router.project-osrm.org/route/v1/driving/';
    private const CACHE_TTL = 2_592_000; // 30 jours : les routes ne changent pas tous les jours

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{lat: float, lon: float}|null null si la ville est introuvable
     */
    public function geocode(string $cityName): ?array
    {
        return $this->cache->get('geocode_'.md5(mb_strtolower($cityName)), function (ItemInterface $item) use ($cityName): ?array {
            $item->expiresAfter(self::CACHE_TTL);

            $results = $this->request(self::NOMINATIM_URL, [
                'q' => $cityName.', Maroc',
                'format' => 'jsonv2',
                'limit' => 1,
                'countrycodes' => 'ma',
            ]);

            if (!isset($results[0]['lat'], $results[0]['lon'])) {
                return null;
            }

            return ['lat' => (float) $results[0]['lat'], 'lon' => (float) $results[0]['lon']];
        });
    }

    /**
     * Itinéraire routier passant par les points donnés, dans l'ordre.
     *
     * @param list<array{lat: float, lon: float}> $points au moins 2 points
     *
     * @return array{legsKm: list<float>, totalKm: float, geometry: list<array{0: float, 1: float}>}
     *               legsKm : distance de chaque tronçon ; geometry : tracé en [lat, lon] pour la carte
     */
    public function route(array $points): array
    {
        if (count($points) < 2) {
            throw new \InvalidArgumentException('Un itinéraire nécessite au moins deux points.');
        }

        // OSRM attend « longitude,latitude » séparés par des points-virgules
        $coordinates = implode(';', array_map(
            fn (array $p) => sprintf('%.5F,%.5F', $p['lon'], $p['lat']),
            $points,
        ));

        return $this->cache->get('route_'.md5($coordinates), function (ItemInterface $item) use ($coordinates): array {
            $item->expiresAfter(self::CACHE_TTL);

            $data = $this->request(self::OSRM_URL.$coordinates, [
                'overview' => 'simplified',
                'geometries' => 'geojson',
            ]);

            if (($data['code'] ?? null) !== 'Ok' || !isset($data['routes'][0]['legs'])) {
                throw new RoutingUnavailableException('OSRM n\'a pas trouvé d\'itinéraire.');
            }

            $route = $data['routes'][0];

            return [
                'legsKm' => array_map(fn (array $leg) => round($leg['distance'] / 1000, 1), $route['legs']),
                'totalKm' => round($route['distance'] / 1000, 1),
                // GeoJSON donne [lon, lat] ; Leaflet attend [lat, lon]
                'geometry' => array_map(fn (array $c) => [$c[1], $c[0]], $route['geometry']['coordinates'] ?? []),
            ];
        });
    }

    /** @param array<string, scalar> $query */
    private function request(string $url, array $query): array
    {
        try {
            return $this->httpClient->request('GET', $url, [
                'query' => $query,
                'headers' => [
                    'User-Agent' => self::USER_AGENT,
                    'Accept-Language' => 'fr',
                ],
                'timeout' => 8,
            ])->toArray();
        } catch (HttpClientException $e) {
            throw new RoutingUnavailableException('Service de cartographie indisponible : '.$e->getMessage(), 0, $e);
        }
    }
}
