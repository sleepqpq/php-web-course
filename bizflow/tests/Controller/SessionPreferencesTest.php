<?php

declare(strict_types=1);
namespace App\Tests\Controller;
use App\Tests\Support\AuthenticatedWebTestCase;
final class SessionPreferencesTest extends AuthenticatedWebTestCase
{
    public function testDashboardPeriodIsRememberedInSession(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/dashboard?period=30d');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('option[value="30d"][selected]');
    }
    public function testOrderFilterIsRememberedInSession(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/orders?status=completed');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/orders');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('option[value="completed"][selected]');
    }
}
