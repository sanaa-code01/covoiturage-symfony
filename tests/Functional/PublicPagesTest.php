<?php

namespace App\Tests\Functional;

/**
 * Les pages publiques s'affichent sans compte.
 */
final class PublicPagesTest extends AppWebTestCase
{
    public function testHomePageShowsTheSearch(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Prenez la route');
        self::assertSelectorExists('form[role=search] select#from');
    }

    public function testLoginAndRegistrationPages(): void
    {
        $this->client->request('GET', '/connexion');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/inscription');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Créer un compte');
    }

    public function testTripPageShowsEveryStop(): void
    {
        $trip = $this->createTrip($this->createUser('conducteur@test.ma'));

        $this->client->request('GET', '/trajet/'.$trip->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Agadir');
        self::assertSelectorTextContains('body', 'Essaouira');
        self::assertSelectorTextContains('body', 'Casablanca');
    }

    public function testSitemapIsXml(): void
    {
        $this->client->request('GET', '/sitemap.xml');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function testMapDataIsJson(): void
    {
        $this->client->request('GET', '/carte/trajets.json');

        self::assertResponseIsSuccessful();
        self::assertJson($this->client->getResponse()->getContent());
    }
}
