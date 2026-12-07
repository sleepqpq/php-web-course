<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticatedWebTestCase;

final class FinalMvpFeaturesTest extends AuthenticatedWebTestCase
{
    public function testManagerCanOpenDiscountSimulator(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/management/discount-simulator');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Симулятор скидки');
    }

    public function testDiscountSimulatorCalculatesAValidScenario(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $crawler = $client->request('GET', '/management/discount-simulator');
        $form = $crawler->selectButton('Рассчитать')->form();
        $form['discount_simulator[plannedVolume]'] = '10';
        $form['discount_simulator[unitPrice]'] = '100.00';
        $form['discount_simulator[unitCost]'] = '60.00';
        $form['discount_simulator[discountPercent]'] = '10';
        $client->submit($form);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', '1 000,00');
    }

    public function testOrdinaryUserCannotOpenDiscountSimulator(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_USER');
        $client->request('GET', '/management/discount-simulator');
        self::assertResponseStatusCodeSame(403);
    }

    public function testManagerCanOpenDashboardWithCustomDatePeriod(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/dashboard?period=custom&from=2026-01-01&to=2026-12-31');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Панель управления');
    }

    public function testDashboardRejectsInvalidCustomDate(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/dashboard?period=custom&from=2026-02-31&to=2026-03-01');
        self::assertResponseStatusCodeSame(400);
    }

    public function testManagerCanOpenProductCreationForm(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/products/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Создание товара');
    }

    public function testSalesRoleCannotOpenProductCreationForm(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('GET', '/products/new');
        self::assertResponseStatusCodeSame(403);
    }

    public function testProductToggleRequiresCsrfToken(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('POST', '/products/1/toggle', ['_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testSalesCannotOpenManagementDashboard(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('GET', '/dashboard');
        self::assertResponseStatusCodeSame(403);
    }

    public function testHealthEndpointDoesNotExposeRuntimeSecrets(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('ok', $data['status']);
        self::assertSame(['application' => 'ok', 'database' => 'ok'], $data['checks']);
        self::assertArrayNotHasKey('php', $data);
        self::assertArrayNotHasKey('dsn', $data);
    }

    public function testOrderAddItemRouteIsPostOnly(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/orders/1/items');
        self::assertResponseStatusCodeSame(405);
    }
}
