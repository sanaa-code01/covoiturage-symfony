<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Qui peut ouvrir quoi : visiteur, passager, administrateur.
 */
final class AccessControlTest extends AppWebTestCase
{
    public static function privatePages(): iterable
    {
        yield 'mes réservations' => ['/mes-reservations'];
        yield 'mes trajets' => ['/conducteur/trajets'];
        yield 'publier un trajet' => ['/conducteur/trajets/nouveau'];
        yield 'mes véhicules' => ['/conducteur/vehicules'];
    }

    #[DataProvider('privatePages')]
    public function testGuestIsSentToLogin(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertResponseRedirects('/connexion');
    }

    public function testPassengerCannotOpenTheBackOffice(): void
    {
        $this->client->loginUser($this->createUser('passager@test.ma'));
        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanOpenTheBackOffice(): void
    {
        $this->client->loginUser($this->createUser('admin@test.ma', ['ROLE_ADMIN']));
        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
    }
}
