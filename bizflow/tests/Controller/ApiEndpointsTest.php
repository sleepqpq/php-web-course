<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Customer;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;
use App\Service\OrderService;
use App\Tests\Support\AuthenticatedWebTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class ApiEndpointsTest extends AuthenticatedWebTestCase
{
    private KernelBrowser $client;
    private Connection $connection;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        parent::tearDown();
    }

    public function testCustomerListUsesDataAndMetaEnvelope(): void
    {
        $this->client->request('GET', '/api/customers');

        self::assertResponseIsSuccessful();
        $json = $this->responseJson();
        self::assertArrayHasKey('data', $json);
        self::assertArrayHasKey('meta', $json);
        self::assertArrayHasKey('page', $json['meta']);
        self::assertArrayHasKey('limit', $json['meta']);
        self::assertArrayHasKey('total', $json['meta']);
    }

    public function testCustomerListHonoursPagination(): void
    {
        $this->client->request('GET', '/api/customers?page=1&limit=5');

        self::assertResponseIsSuccessful();
        $json = $this->responseJson();
        self::assertSame(5, $json['meta']['limit']);
        self::assertLessThanOrEqual(5, count($json['data']));
    }

    public function testCustomerListRejectsExcessiveLimit(): void
    {
        $this->client->request('GET', '/api/customers?limit=100000');

        self::assertResponseStatusCodeSame(400);
        self::assertSame(400, $this->responseJson()['status']);
    }

    public function testCustomerListRejectsNegativePage(): void
    {
        $this->client->request('GET', '/api/customers?page=-1');

        self::assertResponseStatusCodeSame(400);
    }

    public function testCustomerListRejectsUnknownStatus(): void
    {
        $this->client->request('GET', '/api/customers?status=archived');

        self::assertResponseStatusCodeSame(400);
    }

    public function testCustomerListSupportsSearch(): void
    {
        $this->client->request('GET', '/api/customers?search=employee01&limit=10');

        self::assertResponseIsSuccessful();
        $json = $this->responseJson();
        self::assertNotEmpty($json['data']);
        self::assertStringContainsString('employee01', strtolower($json['data'][0]['email']));
    }

    public function testCustomerDetailsReturnsPublicFieldsOnly(): void
    {
        $customer = static::getContainer()->get(CustomerRepository::class)->findOneBy(['email' => 'employee01@company.test']);
        self::assertInstanceOf(Customer::class, $customer);

        $this->client->request('GET', '/api/customers/' . $customer->getId());

        self::assertResponseIsSuccessful();
        $json = $this->responseJson();
        self::assertSame($customer->getEmail(), $json['data']['email']);
        self::assertArrayNotHasKey('comment', $json['data']);
        self::assertArrayNotHasKey('password', $json['data']);
    }

    public function testMissingCustomerReturns404(): void
    {
        $this->client->request('GET', '/api/customers/99999999');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(404, $this->responseJson()['status']);
    }

    public function testCustomerCreateReturns201AndIdentifier(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'API тестовый сотрудник',
            'email' => 'api.create.' . bin2hex(random_bytes(4)) . '@company.test',
        ], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(201);
        $json = $this->responseJson();
        self::assertArrayHasKey('data', $json);
        self::assertArrayHasKey('id', $json['data']);
        self::assertResponseHeaderSame('Location', '/api/customers/' . $json['data']['id']);
    }

    public function testCustomerCreateRejectsEmptyName(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => ' ',
            'email' => 'empty.name.' . bin2hex(random_bytes(3)) . '@company.test',
        ], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testCustomerCreateRejectsInvalidEmail(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->jsonRequest('POST', '/api/customers', ['name' => 'Проверка', 'email' => 'wrong-email'], [
            'HTTP_X_CSRF_TOKEN' => $token,
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testCustomerCreateRejectsDuplicateEmail(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Дубликат',
            'email' => 'employee01@company.test',
        ], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testCustomerCreateRejectsUnknownFields(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Неизвестное поле',
            'email' => 'unknown.field.' . bin2hex(random_bytes(3)) . '@company.test',
            'isAdmin' => true,
        ], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(400);
    }

    public function testPatchCustomerUpdatesOnlyProvidedFields(): void
    {
        $customer = static::getContainer()->get(CustomerRepository::class)->findOneBy(['email' => 'employee01@company.test']);
        self::assertInstanceOf(Customer::class, $customer);
        $token = $this->csrfToken('api_customer_patch_' . $customer->getId());

        $this->client->jsonRequest('PATCH', '/api/customers/' . $customer->getId(), ['company' => 'Отдел тестирования'], [
            'HTTP_X_CSRF_TOKEN' => $token,
        ]);

        self::assertResponseStatusCodeSame(204);
        self::assertSame('', $this->client->getResponse()->getContent());

        // PATCH вернул 204 без тела — проверяем факт записи через последующий GET.
        $this->client->request('GET', '/api/customers/' . $customer->getId());
        self::assertResponseIsSuccessful();
        self::assertSame('Отдел тестирования', $this->responseJson()['data']['company']);
    }

    public function testCustomerCreateRejectsEmptyJsonBody(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->request('POST', '/api/customers', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $token,
        ], '   ');

        self::assertResponseStatusCodeSame(400);
    }

    public function testCustomerCreateRejectsEmptyJsonObject(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->request('POST', '/api/customers', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $token,
        ], '{}');

        self::assertResponseStatusCodeSame(422);
    }

    public function testOrderStatusRejectsUnknownEnumValue(): void
    {
        $order = static::getContainer()->get(SalesOrderRepository::class)->findOneBy([]);
        self::assertInstanceOf(SalesOrder::class, $order);
        $token = $this->csrfToken('api_order_status_' . $order->getId());

        $this->client->jsonRequest('PATCH', '/api/orders/' . $order->getId() . '/status', ['status' => 'unknown_status'], [
            'HTTP_X_CSRF_TOKEN' => $token,
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testCustomerCreateRejectsMissingCsrfToken(): void
    {
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'CSRF check',
            'email' => 'csrf.' . bin2hex(random_bytes(3)) . '@company.test',
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testCustomerCreateRejectsWrongContentType(): void
    {
        $this->client->request(
            'POST',
            '/api/customers',
            [],
            [],
            ['CONTENT_TYPE' => 'text/plain', 'HTTP_ACCEPT' => 'application/json'],
            '{"name":"No content type"}',
        );

        self::assertResponseStatusCodeSame(415);
    }

    public function testCustomerCreateRejectsMalformedJson(): void
    {
        $token = $this->getAjaxCsrfToken();
        $this->client->request(
            'POST',
            '/api/customers',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $token],
            '{"name":',
        );

        self::assertResponseStatusCodeSame(400);
    }

    public function testProductEndpointsReturnListAndDetail(): void
    {
        $product = static::getContainer()->get(ProductRepository::class)->findOneBy(['sku' => 'WORK-001']);
        self::assertInstanceOf(Product::class, $product);

        $this->client->request('GET', '/api/products?limit=10');
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('meta', $this->responseJson());

        $this->client->request('GET', '/api/products/' . $product->getId());
        self::assertResponseIsSuccessful();
        self::assertSame($product->getSku(), $this->responseJson()['data']['sku']);
    }

    public function testOrderListAndDetailsAreAvailable(): void
    {
        $order = static::getContainer()->get(SalesOrderRepository::class)->findOneBy([]);
        self::assertInstanceOf(SalesOrder::class, $order);

        $this->client->request('GET', '/api/orders?limit=10');
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('meta', $this->responseJson());

        $this->client->request('GET', '/api/orders/' . $order->getId());
        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('items', $this->responseJson()['data']);
    }

    public function testOrderCreateReturnsNewResourceId(): void
    {
        $customer = static::getContainer()->get(CustomerRepository::class)->findOneBy(['email' => 'employee01@company.test']);
        $product = static::getContainer()->get(ProductRepository::class)->findOneBy(['sku' => 'WORK-001']);
        self::assertInstanceOf(Customer::class, $customer);
        self::assertInstanceOf(Product::class, $product);

        $token = $this->csrfToken('api_order_create');
        $this->client->jsonRequest('POST', '/api/orders', [
            'customerId' => $customer->getId(),
            'productId' => $product->getId(),
            'quantity' => 1,
        ], ['HTTP_X_CSRF_TOKEN' => $token]);

        self::assertResponseStatusCodeSame(201);
        self::assertArrayHasKey('id', $this->responseJson());
    }

    public function testOrderStatusChangeUsesExistingTransitionRules(): void
    {
        $customer = static::getContainer()->get(CustomerRepository::class)->findOneBy(['email' => 'employee01@company.test']);
        $product = static::getContainer()->get(ProductRepository::class)->findOneBy(['sku' => 'WORK-001']);
        $user = static::getContainer()->get(\App\Repository\UserRepository::class)->findOneBy(['email' => 'manager@bizflow.local']);
        self::assertInstanceOf(Customer::class, $customer);
        self::assertInstanceOf(Product::class, $product);
        self::assertInstanceOf(User::class, $user);
        $order = static::getContainer()->get(OrderService::class)->createOrder($customer, $product, 1, $user);

        $token = $this->csrfToken('api_order_status_' . $order->getId());
        $this->client->jsonRequest('PATCH', '/api/orders/' . $order->getId() . '/status', ['status' => 'paid'], [
            'HTTP_X_CSRF_TOKEN' => $token,
        ]);

        self::assertResponseStatusCodeSame(409, 'Нельзя перейти из new сразу в paid.');
    }

    /** @return array<string, mixed> */
    private function responseJson(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertIsString($content);
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        return $decoded;
    }

    /**
     * Выдаёт CSRF-токен внутри контекста реального запроса: после завершения
     * запроса RequestStack пуст, и токен-менеджер не видит сессию клиента.
     */
    private function csrfToken(string $tokenId): string
    {
        $this->client->request('GET', '/sandbox/ajax');
        self::assertResponseIsSuccessful();
        $request = $this->client->getRequest();
        $stack = static::getContainer()->get('request_stack');
        $stack->push($request);
        try {
            $token = static::getContainer()->get(CsrfTokenManagerInterface::class)->getToken($tokenId)->getValue();
            $request->getSession()->save();
        } finally {
            $stack->pop();
        }

        return $token;
    }

    private function getAjaxCsrfToken(): string
    {
        $crawler = $this->client->request('GET', '/sandbox/ajax');
        self::assertResponseIsSuccessful();
        $token = $crawler->filter('#create-form')->attr('data-csrf-token');
        self::assertIsString($token);
        return $token;
    }
}
