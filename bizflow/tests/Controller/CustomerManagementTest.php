<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CustomerManagementTest extends WebTestCase
{
    public function testCustomerListCanBeSearchedCaseInsensitively(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers?search=' . rawurlencode('иван'));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Иван Петров');
        self::assertStringNotContainsString('Анна Смирнова', (string) $client->getResponse()->getContent());
    }

    public function testSortParameterUsesOnlyWhitelistedFields(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers?sort=' . rawurlencode('name;DROP TABLE customers'));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('table');
        self::assertSelectorTextContains('body', 'Иван Петров');
    }

    public function testNewCustomerFormCanBeOpened(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Добавление сотрудника');
        self::assertSelectorExists('input[name="customer[name]"]');
        self::assertSelectorExists('input[name="customer[email]"]');
        self::assertSelectorExists('input[name="customer[_token]"]');
    }

    public function testValidCustomerCanBeCreatedAndIsStoredInSession(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Новый сотрудник';
        $form['customer[email]'] = 'new.employee@company.test';
        $form['customer[phone]'] = '+7 900 555-66-77';
        $form['customer[company]'] = 'Служба поддержки';
        $form['customer[comment]'] = 'Тестовая запись для ЛР-04.';

        $client->submit($form);

        self::assertResponseRedirects('/customers/4');
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Новый сотрудник');
        self::assertSelectorTextContains('body', 'new.employee@company.test');
        self::assertSelectorTextContains('body', 'Сотрудник «Новый сотрудник» добавлен.');

        $client->request('GET', '/customers');
        self::assertSelectorTextContains('body', 'Новый сотрудник');
    }

    public function testBlankNameIsRejectedByServerValidation(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = '';
        $form['customer[email]'] = 'valid.email@company.test';

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Укажите имя сотрудника.');
    }

    public function testInvalidEmailIsRejectedByServerValidation(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Проверка email';
        $form['customer[email]'] = 'not-an-email';

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Введите корректный адрес электронной почты.');
    }

    public function testCommentLongerThanOneThousandCharactersIsRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Сотрудник с длинным комментарием';
        $form['customer[email]'] = 'long.comment@company.test';
        $form['customer[comment]'] = str_repeat('x', 1001);

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Комментарий не должен превышать 1000 символов.');
    }

    public function testInvalidCsrfTokenIsRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Сотрудник без CSRF';
        $form['customer[email]'] = 'csrf@company.test';
        $form['customer[_token]'] = 'invalid-token';

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.form-errors');
    }

    public function testUnknownFormFieldIsRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $values = $form->getPhpValues();
        $values['customer']['name'] = 'Сотрудник с лишним полем';
        $values['customer']['email'] = 'extra.field@company.test';
        $values['customer']['unexpected'] = 'unexpected value';

        $client->request('POST', '/customers/new', $values);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.form-errors');
    }

    public function testCustomerCanBeEdited(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/1/edit');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Иван Петров — обновлённая запись';
        $form['customer[email]'] = 'ivan.updated@company.test';
        $client->submit($form);

        self::assertResponseRedirects('/customers/1');
        $client->followRedirect();
        self::assertSelectorTextContains('h1', 'Иван Петров — обновлённая запись');
        self::assertSelectorTextContains('body', 'ivan.updated@company.test');
    }

    public function testEditingUnknownCustomerReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers/999/edit');

        self::assertResponseStatusCodeSame(404);
    }

    public function testUserHtmlIsEscapedInCustomerPage(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = '<script>alert(1)</script>';
        $form['customer[email]'] = 'xss.check@company.test';
        $client->submit($form);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $content);
        self::assertStringNotContainsString('<script>alert(1)</script>', $content);
    }

    public function testProductsMenuPageCanBeOpened(): void
    {
        $client = static::createClient();
        $client->request('GET', '/products');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Товары и работы');
        self::assertSelectorTextContains('body', 'Первичная диагностика');
    }
}
