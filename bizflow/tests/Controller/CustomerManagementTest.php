<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Customer;
use App\Repository\CustomerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Regression coverage for the move from the Lab04 session demo to Doctrine persistence. */
final class CustomerManagementTest extends WebTestCase
{
    /** @var list<string> */
    private array $trackedEmails = [];

    private function trackEmail(string $email): string
    {
        $this->trackedEmails[] = $email;

        return $email;
    }

    protected function tearDown(): void
    {
        if ($this->trackedEmails !== [] && static::$booted) {
            try {
                $container = static::getContainer();
                $em = $container->get(EntityManagerInterface::class);
                $repo = $container->get(CustomerRepository::class);
                $removed = false;

                foreach (array_unique($this->trackedEmails) as $email) {
                    $customer = $repo->findOneBy(['email' => $email]);
                    if ($customer instanceof Customer) {
                        $em->remove($customer);
                        $removed = true;
                    }
                }

                if ($removed) {
                    $em->flush();
                }
            } catch (\Throwable) {
            }
        }

        $this->trackedEmails = [];
        parent::tearDown();
    }
    public function testCustomerListCanBeSearchedCaseInsensitively(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers?search=' . rawurlencode('ИВАН'));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('table');
        self::assertStringContainsString('employee03@company.test', (string) $client->getResponse()->getContent());
    }

    public function testSortParameterUsesOnlyWhitelistedFields(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers?sort=' . rawurlencode('name;DROP TABLE app_customers'));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('table');
        self::assertSelectorTextContains('body', 'employee01@company.test');
    }

    public function testNewCustomerFormCanBeOpened(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Добавление сотрудника');
        self::assertSelectorExists('input[name="customer[name]"]');
        self::assertSelectorExists('input[name="customer[email]"]');
        self::assertSelectorExists('input[name="customer[_token]"]');
    }

    public function testValidCustomerCanBeCreatedInDoctrine(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $email = $this->trackEmail('employee-' . bin2hex(random_bytes(5)) . '@test.example');
        $form['customer[name]'] = 'Новый ORM-сотрудник';
        $form['customer[email]'] = $email;
        $form['customer[phone]'] = '+7 900 555-66-77';
        $form['customer[company]'] = 'Служба поддержки';
        $form['customer[comment]'] = 'Проверка Doctrine ORM.';
        $client->submit($form);

        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Новый ORM-сотрудник');
        self::assertSame($email, static::getContainer()->get(CustomerRepository::class)->findOneBy(['email' => $email])?->getEmail());
    }

    public function testBlankNameIsRejectedByServerValidation(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = '';
        $form['customer[email]'] = 'valid.blank-' . bin2hex(random_bytes(4)) . '@example.test';
        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Укажите имя сотрудника.');
    }

    public function testBlankEmailIsRejectedByServerValidation(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Сотрудник без email';
        $form['customer[email]'] = '';
        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Укажите электронную почту.');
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
        $form['customer[email]'] = 'long-' . bin2hex(random_bytes(4)) . '@example.test';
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
        $form['customer[name]'] = 'Без CSRF';
        $form['customer[email]'] = 'csrf-' . bin2hex(random_bytes(4)) . '@example.test';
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
        $values['customer']['name'] = 'Лишнее поле';
        $values['customer']['email'] = 'extra-' . bin2hex(random_bytes(4)) . '@example.test';
        $values['customer']['unexpected'] = 'unexpected value';
        $client->request('POST', '/customers/new', $values);

        self::assertResponseStatusCodeSame(422);
    }

    public function testCustomerCanBeEdited(): void
    {
        $client = static::createClient();
        $email = $this->trackEmail('edit-before-' . bin2hex(random_bytes(5)) . '@example.test');
        $customer = (new Customer())
            ->setName('Временный сотрудник для редактирования')
            ->setEmail($email)
            ->setCompany('Тестовый отдел');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($customer);
        $entityManager->flush();
        $customerId = $customer->getId();

        $crawler = $client->request('GET', '/customers/' . $customerId . '/edit');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Имя после Doctrine-редактирования';
        $form['customer[email]'] = $this->trackEmail('edited-' . bin2hex(random_bytes(5)) . '@example.test');
        $client->submit($form);

        self::assertResponseRedirects('/customers/' . $customerId);
        $client->followRedirect();
        self::assertSelectorTextContains('h1', 'Имя после Doctrine-редактирования');
    }

    public function testEditingUnknownCustomerReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/customers/999999/edit');

        self::assertResponseStatusCodeSame(404);
    }

    public function testUserHtmlIsEscapedInCustomerPage(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = '<script>alert(1)</script>';
        $form['customer[email]'] = $this->trackEmail('xss-' . bin2hex(random_bytes(4)) . '@example.test');
        $client->submit($form);
        $client->followRedirect();
        $content = (string) $client->getResponse()->getContent();

        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $content);
        self::assertStringNotContainsString('<script>alert(1)</script>', $content);
    }

    public function testDuplicateCustomerEmailIsRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/customers/new');
        $form = $crawler->selectButton('Сохранить сотрудника')->form();
        $form['customer[name]'] = 'Повторный email';
        $form['customer[email]'] = 'employee01@company.test';
        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Сотрудник с таким email уже существует.');
    }
}
