<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticatedWebTestCase;

final class ApiAuthorizationTest extends AuthenticatedWebTestCase
{
    public function testUserWithoutSalesRoleCannotReadApi(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_USER');
        $client->request('GET', '/api/customers');

        self::assertResponseStatusCodeSame(403);
        $content = $client->getResponse()->getContent();
        self::assertIsString($content);
        $json = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(403, $json['status']);
        self::assertArrayHasKey('errors', $json);
    }
}
