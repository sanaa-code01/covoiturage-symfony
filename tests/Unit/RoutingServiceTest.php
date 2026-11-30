<?php

namespace App\Tests\Unit;

use App\Exception\RoutingUnavailableException;
use App\Service\RoutingService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Les appels à Nominatim et OSRM sont simulés (MockHttpClient) :
 * les tests ne dépendent pas d'Internet et ne sollicitent pas les serveurs publics.
 */
final class RoutingServiceTest extends TestCase
{
    public function testGeocodeRenvoieLesCoordonneesEtEnvoieUnUserAgent(): void
    {
        $requests = [];
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = ['url' => $url, 'userAgent' => $options['normalized_headers']['user-agent'][0] ?? ''];

            return new MockResponse(json_encode([['lat' => '30.4202', 'lon' => '-9.5982']]));
        });
        $service = new RoutingService($http, new ArrayAdapter());

        self::assertSame(['lat' => 30.4202, 'lon' => -9.5982], $service->geocode('Agadir'));
        self::assertStringContainsString('nominatim.openstreetmap.org', $requests[0]['url']);
        self::assertStringContainsString('CovoiturageMaroc', $requests[0]['userAgent']);
    }

    public function testUneVilleDejaGeocodeeNeRappellePasNominatim(): void
    {
        $calls = 0;
        $http = new MockHttpClient(function () use (&$calls) {
            ++$calls;

            return new MockResponse(json_encode([['lat' => '31.63', 'lon' => '-7.99']]));
        });
        $service = new RoutingService($http, new ArrayAdapter());

        $service->geocode('Marrakech');
        $service->geocode('Marrakech');

        self::assertSame(1, $calls, 'La deuxième demande doit venir du cache.');
    }

    public function testVilleIntrouvable(): void
    {
        $service = new RoutingService(new MockHttpClient(new MockResponse('[]')), new ArrayAdapter());

        self::assertNull($service->geocode('Ville imaginaire'));
    }

    public function testItineraireDonneLaDistanceDeChaqueTroncon(): void
    {
        $osrm = [
            'code' => 'Ok',
            'routes' => [[
                'distance' => 425300.0,
                'legs' => [['distance' => 172860.0], ['distance' => 252440.0]],
                'geometry' => ['coordinates' => [[-9.59, 30.42], [-9.76, 31.51], [-7.59, 33.57]]],
            ]],
        ];
        $service = new RoutingService(new MockHttpClient(new MockResponse(json_encode($osrm))), new ArrayAdapter());

        $route = $service->route([
            ['lat' => 30.42, 'lon' => -9.59],
            ['lat' => 31.51, 'lon' => -9.76],
            ['lat' => 33.57, 'lon' => -7.59],
        ]);

        self::assertSame([172.9, 252.4], $route['legsKm']);
        self::assertSame(425.3, $route['totalKm']);
        self::assertSame([30.42, -9.59], $route['geometry'][0], 'Le tracé doit être converti en [lat, lon] pour Leaflet.');
    }

    public function testServiceIndisponible(): void
    {
        $service = new RoutingService(new MockHttpClient(new MockResponse('', ['http_code' => 503])), new ArrayAdapter());

        $this->expectException(RoutingUnavailableException::class);
        $service->route([['lat' => 30.42, 'lon' => -9.59], ['lat' => 31.63, 'lon' => -7.99]]);
    }
}
