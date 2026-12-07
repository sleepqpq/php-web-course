<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticatedWebTestCase;

final class BasicRoutesTest extends AuthenticatedWebTestCase
{
    public function testHomeIsSuccessfulForGuest(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function testDashboardIsSuccessfulForAuthenticatedUser(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Панель управления');
    }

    public function testCustomersAndOrdersUseDoctrineRecords(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('GET', '/customers');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('table');

        $client->request('GET', '/orders');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('table');
    }

    public function testProductListAndCustomerOrderHistoryAreAvailable(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/products');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/customers/1');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'История заявок');
    }

    public function testHealthAndRequestInfoStillWorkForGuests(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/request-info');
        self::assertResponseIsSuccessful();
    }

    public function testUnknownRouteReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', '/missing-path');
        self::assertResponseStatusCodeSame(404);
    }
}
