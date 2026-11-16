<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

// Ce test vérifie que l'API utilisateur rejette correctement les requêtes invalides
class UserApiTest extends WebTestCase
{
    // Teste la réjection d'un JSON invalide
    public function testRegisterRejectsInvalidJson(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/register', [], [], ['CONTENT_TYPE' => 'application/json'], '{');

        self::assertResponseStatusCodeSame(400);
        self::assertSame(
            'Le JSON est invalide',
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR)['message']
        );
    }

    // Teste la réjection de données invalides
    public function testRegisterRejectsInvalidData(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/register', [
            'email' => 'not-an-email',
            'password' => 'short',
            'passwordConfirmation' => 'different',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            'Données invalides',
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR)['message']
        );
    }

    // Teste la réjection de l'absence de credentials lors du login
    public function testLoginRejectsMissingCredentials(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/login', []);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            'Données invalides',
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR)['message']
        );
    }
}
