<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CustomerFormTest extends WebTestCase
{
    public function testCustomerDemoFormCanBeOpened(): void
    {
        $client = static::createClient();
        $client->request('GET', '/demo/customer-form');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Демонстрационная форма сотрудника');
    }

    public function testInvalidCustomerFormReturnsUnprocessableEntity(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/demo/customer-form');
        $form = $crawler->selectButton('Проверить данные')->form();
        $form['customer_demo[name]'] = '';
        $form['customer_demo[email]'] = 'not-an-email';

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Укажите имя сотрудника.');
    }

    public function testValidCustomerFormShowsValidatedDataWithoutPersistingIt(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/demo/customer-form');
        $form = $crawler->selectButton('Проверить данные')->form();
        $form['customer_demo[name]'] = 'Тестовый сотрудник';
        $form['customer_demo[email]'] = 'demo.user@company.test';

        $client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Тестовый сотрудник');
        self::assertSelectorTextContains('body', 'Данные никуда не сохраняются');
    }
}
