<?php

namespace App\Tests\Functional;

use App\Entity\Booking;

/**
 * Parcours complet d'un passager : ouvrir un trajet, réserver une portion, la retrouver dans ses réservations.
 */
final class BookingFlowTest extends AppWebTestCase
{
    public function testPassengerBooksOnlyThePortionEssaouiraCasablanca(): void
    {
        $trip = $this->createTrip($this->createUser('conducteur@test.ma'));
        $stops = $trip->getStops()->getValues(); // [0] Agadir, [1] Essaouira, [2] Casablanca
        $this->client->loginUser($this->createUser('passager@test.ma'));

        $crawler = $this->client->request('GET', '/trajet/'.$trip->getId());
        $form = $crawler->selectButton('Réserver')->form();
        $form['from'] = (string) $stops[1]->getId();   // je monte à Essaouira
        $form['to'] = (string) $stops[2]->getId();     // je descends à Casablanca
        $form['seats'] = '2';                          // 2 places
        $this->client->submit($form);

        self::assertResponseRedirects('/mes-reservations');            // on arrive sur « Mes réservations »
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Réservation confirmée');

        $booking = $this->em->getRepository(Booking::class)->findOneBy([]);
        self::assertSame(2, $booking->getSeats());
        self::assertSame(40000, $booking->getTotalPriceCents()); // 2 places × 200 DH, en centimes
    }

    public function testCannotBookMoreSeatsThanFree(): void
    {
        $trip = $this->createTrip($this->createUser('conducteur@test.ma'), seats: 3);
        $this->client->loginUser($this->createUser('passager@test.ma'));

        $crawler = $this->client->request('GET', '/trajet/'.$trip->getId());
        $form = $crawler->selectButton('Réserver')->form();
        $form['seats'] = '4';                          // une place de plus que le trajet n'en offre
        $this->client->submit($form);

        self::assertResponseRedirects('/trajet/'.$trip->getId()); // on revient sur le trajet
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'Il ne reste que');
        self::assertSame(0, $this->em->getRepository(Booking::class)->count([]));
    }
}
