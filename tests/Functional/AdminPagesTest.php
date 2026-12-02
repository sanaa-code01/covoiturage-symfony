<?php

namespace App\Tests\Functional;

use App\Entity\Booking;
use App\Service\BookingService;

/**
 * Chaque écran du back-office s'affiche, avec des données (dont les statuts, qui sont des enums PHP).
 */
final class AdminPagesTest extends AppWebTestCase
{
    public function testEveryListOfTheBackOfficeOpens(): void
    {
        $trip = $this->createTrip($this->createUser('conducteur@test.ma'));
        $stops = $trip->getStops()->getValues();
        $passenger = $this->createUser('passager@test.ma');
        (new BookingService($this->em, $this->em->getRepository(Booking::class)))->book($trip, $passenger, $stops[0], $stops[2], 1);

        $this->client->loginUser($this->createUser('admin@test.ma', ['ROLE_ADMIN']));
        $router = static::getContainer()->get('router');

        foreach (['trip', 'trip_stop', 'booking', 'review', 'user', 'vehicle', 'city'] as $entity) {
            $this->client->request('GET', $router->generate('admin_'.$entity.'_index'));
            self::assertResponseIsSuccessful('Liste '.$entity);
        }
        self::assertSelectorTextContains('body', 'Agadir');

        // La liste des trajets affiche bien l'itinéraire, pas « Inaccessible »
        $this->client->request('GET', $router->generate('admin_trip_index'));
        self::assertSelectorTextContains('table.datagrid', 'Agadir → Casablanca');
        self::assertSelectorTextNotContains('table.datagrid', 'Inaccessible');
    }
}
