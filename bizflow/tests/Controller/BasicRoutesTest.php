<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BasicRoutesTest extends WebTestCase
{
    public function testHomePageReturnsSuccessfulHtmlResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Корпоративная система заявок техподдержки');
    }

    public function testHealthReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('ok', $payload['status']);
        self::assertSame('BizFlow', $payload['application']);
    }

    public function testDashboardPageReturnsSuccessfulResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/dashboard');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Панель системы');
    }

    public function testCustomerListReturnsSuccessfulResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Иван Петров');
    }

    public function testExistingCustomerPageReturnsSuccessfulResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers/1');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Иван Петров');
    }

    public function testInvalidCustomerIdDoesNotMatchRoute(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers/0');

        self::assertResponseStatusCodeSame(404);
    }

    public function testMissingCustomerReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers/999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testOrderListReturnsSuccessfulResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/orders');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Диагностика ноутбука');
    }

    public function testExistingOrderPageReturnsSuccessfulResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/orders/1');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Заявка №1');
    }

    public function testMissingOrderReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/orders/999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testRequestInfoReturnsOnlyRequestedSafeFields(): void
    {
        $client = static::createClient();
        $client->request('GET', '/request-info?source=test', server: [
            'HTTP_USER_AGENT' => 'Lab03-Test-Agent',
            'HTTP_AUTHORIZATION' => 'Bearer do-not-return-this',
            'HTTP_COOKIE' => 'session=do-not-return-this',
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('GET', $payload['method']);
        self::assertSame('/request-info', $payload['path']);
        self::assertSame(['source' => 'test'], $payload['query']);
        self::assertSame('Lab03-Test-Agent', $payload['userAgent']);
        self::assertArrayNotHasKey('cookie', $payload);
        self::assertArrayNotHasKey('authorization', $payload);
        self::assertStringNotContainsString('do-not-return-this', (string) $client->getResponse()->getContent());
    }

    public function testUnknownUrlReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/unknown-url');

        self::assertResponseStatusCodeSame(404);
    }

    public function testUnsupportedHttpMethodReturnsMethodNotAllowed(): void
    {
        $client = static::createClient();
        $client->request('POST', '/health');

        self::assertResponseStatusCodeSame(405);
    }

    public function testYamlConfiguredRouteWorks(): void
    {
        $client = static::createClient();
        $client->request('GET', '/support-info');

        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('YAML', $payload['route_source']);
    }

    public function testPhpConfiguredRouteWorks(): void
    {
        $client = static::createClient();
        $client->request('GET', '/about');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'О приложении');
    }
}
