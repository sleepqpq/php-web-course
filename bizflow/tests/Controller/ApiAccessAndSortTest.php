<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticatedWebTestCase;

final class ApiAccessAndSortTest extends AuthenticatedWebTestCase
{
    public function testAnonymousGetReturnsJson401InsteadOfLoginRedirect(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/customers', [], [], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
        $json = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(401, $json['status']);
        self::assertArrayHasKey('detail', $json);
        self::assertFalse($client->getResponse()->headers->has('Location'));
    }

    public function testAnonymousPostReturnsJson401(): void
    {
        $client = static::createClient();
        $client->jsonRequest('POST', '/api/customers', ['name' => 'Аноним', 'email' => 'anon@company.test']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testWebPagesStillRedirectAnonymousUsersToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers');

        self::assertResponseRedirects('http://localhost/login');
    }

    public function testUserWithoutSalesRoleCannotWriteViaApi(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_USER');
        $client->jsonRequest('POST', '/api/customers', ['name' => 'Тест', 'email' => 'no.role@company.test']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testListSortAcceptsKnownFieldsAndRejectsUnknown(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        foreach (['name', '-name', 'email', 'createdAt'] as $sort) {
            $client->request('GET', '/api/customers?sort=' . $sort);
            self::assertResponseIsSuccessful($sort);
        }
        $client->request('GET', '/api/customers?sort=password');
        self::assertResponseStatusCodeSame(400);

        foreach (['name', 'sku', 'priceCents', 'createdAt'] as $sort) {
            $client->request('GET', '/api/products?sort=' . $sort);
            self::assertResponseIsSuccessful('products sort=' . $sort);
        }
        $client->request('GET', '/api/products?sort=id');
        self::assertResponseStatusCodeSame(400);

        foreach (['createdAt', 'orderNumber', 'status'] as $sort) {
            $client->request('GET', '/api/orders?sort=' . $sort);
            self::assertResponseIsSuccessful('orders sort=' . $sort);
        }
        $client->request('GET', '/api/orders?sort=totalCents');
        self::assertResponseStatusCodeSame(400);
    }
}
