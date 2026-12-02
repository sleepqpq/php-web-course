<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Customer;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Repository\CustomerRepository;
use App\Repository\SalesOrderRepository;
use App\Repository\UserRepository;
use App\Tests\Support\AuthenticatedWebTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class OrderAuthorizationTest extends AuthenticatedWebTestCase
{
    public function testSalesCanCreateAnOrderAndItIsLinkedToTheAuthenticatedUser(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $crawler = $client->request('GET', '/orders/new');
        $form = $crawler->selectButton('Сохранить заявку')->form();
        $form['create_order[customer]'] = '1';
        $form['create_order[product]'] = '1';
        $form['create_order[quantity]'] = '2';
        $client->submit($form);
        self::assertResponseRedirects();
        $location = (string) $client->getResponse()->headers->get('Location');
        preg_match('#/orders/([1-9][0-9]*)$#', $location, $match);
        self::assertNotEmpty($match[1] ?? null);
        $order = static::getContainer()->get(SalesOrderRepository::class)->find((int) $match[1]);
        self::assertInstanceOf(SalesOrder::class, $order);
        self::assertSame('sales@bizflow.local', $order->getCreatedBy()?->getEmail());
        self::assertCount(1, $order->getItems());
    }

    public function testSalesCannotChangeStatus(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('POST', '/orders/1/status', ['status' => 'confirmed', '_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testSalesCannotDeleteOrder(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('POST', '/orders/1/delete', ['_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testManagerCanChangeStatusWithCsrfToken(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $order = $this->createIndependentOrder();
        $crawler = $client->request('GET', '/orders/' . $order->getId());
        $form = $crawler->filter('form[action="/orders/' . $order->getId() . '/status"]')->form();
        $form['status'] = 'confirmed';
        $client->submit($form);
        self::assertResponseRedirects('/orders/' . $order->getId());
        self::assertSame('confirmed', static::getContainer()->get(SalesOrderRepository::class)->find($order->getId())?->getStatus());
    }

    public function testAdminCanOpenUserManagement(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_ADMIN');
        $client->request('GET', '/admin/users');
        self::assertResponseIsSuccessful();
    }

    private function createIndependentOrder(): SalesOrder
    {
        $container = static::getContainer();
        $customer = $container->get(CustomerRepository::class)->findOneBy(['email' => 'employee01@company.test']);
        $sales = $container->get(UserRepository::class)->findOneBy(['email' => 'sales@bizflow.local']);
        self::assertInstanceOf(Customer::class, $customer);
        self::assertInstanceOf(User::class, $sales);
        $order = new SalesOrder($customer, 'AUTH-' . strtoupper(bin2hex(random_bytes(6))), 'new', $sales);
        $em = $container->get(EntityManagerInterface::class);
        $em->persist($order);
        $em->flush();
        return $order;
    }
}
