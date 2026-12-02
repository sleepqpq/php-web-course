<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Customer;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Enum\OrderStatus;
use App\Service\OrderNumberGenerator;
use App\Service\OrderService;
use App\Service\PricingService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderStatusTest extends TestCase
{
    #[DataProvider('allowedTransitionsProvider')]
    public function testAllowedTransitions(OrderStatus $from, OrderStatus $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));

        $customer = new Customer();
        $customer->setName('Client')->setEmail('client@example.com');
        $order = new SalesOrder($customer, 'ORD-TEST-01', $from->value);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('flush');

        $service = new OrderService($em, new OrderNumberGenerator(), new PricingService([], 30.0));
        $service->changeStatus($order, $to);

        $this->assertSame($to->value, $order->getStatus());
    }

    #[DataProvider('forbiddenTransitionsProvider')]
    public function testForbiddenTransitions(OrderStatus $from, OrderStatus $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));

        $customer = new Customer();
        $customer->setName('Client')->setEmail('client@example.com');
        $order = new SalesOrder($customer, 'ORD-TEST-02', $from->value);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');

        $service = new OrderService($em, new OrderNumberGenerator(), new PricingService([], 30.0));

        $this->expectException(\DomainException::class);
        $service->changeStatus($order, $to);
    }

    public function testCreateOrderUsesGeneratorAndFlushes(): void
    {
        $customer = new Customer();
        $customer->setName('Acme')->setEmail('acme@example.com');

        $product = new Product();
        $product->setSku('SKU-1')->setName('Widget')->setPriceCents(5000);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->exactly(2))->method('persist');
        $em->expects($this->once())->method('flush');

        $generator = new OrderNumberGenerator('TEST');
        $service = new OrderService($em, $generator, new PricingService([], 30.0));
        $order = $service->createOrder($customer, $product, 2);

        $this->assertMatchesRegularExpression('/^TEST-\d{12}-[0-9A-F]{4}$/', $order->getOrderNumber());
        $this->assertSame('new', $order->getStatus());
        $this->assertCount(1, $order->getItems());
        $this->assertInstanceOf(OrderItem::class, $order->getItems()->first());
    }

    /**
     * @return list<array{0: OrderStatus, 1: OrderStatus}>
     */
    public static function allowedTransitionsProvider(): array
    {
        return [
            [OrderStatus::NEW, OrderStatus::CONFIRMED],
            [OrderStatus::CONFIRMED, OrderStatus::PAID],
            [OrderStatus::PAID, OrderStatus::SHIPPED],
            [OrderStatus::SHIPPED, OrderStatus::COMPLETED],
            [OrderStatus::NEW, OrderStatus::CANCELLED],
            [OrderStatus::CONFIRMED, OrderStatus::CANCELLED],
        ];
    }

    /**
     * @return list<array{0: OrderStatus, 1: OrderStatus}>
     */
    public static function forbiddenTransitionsProvider(): array
    {
        return [
            [OrderStatus::COMPLETED, OrderStatus::NEW],
            [OrderStatus::CANCELLED, OrderStatus::PAID],
            [OrderStatus::NEW, OrderStatus::PAID],
            [OrderStatus::NEW, OrderStatus::SHIPPED],
            [OrderStatus::NEW, OrderStatus::COMPLETED],
            [OrderStatus::PAID, OrderStatus::CANCELLED],
            [OrderStatus::SHIPPED, OrderStatus::CANCELLED],
            [OrderStatus::COMPLETED, OrderStatus::CANCELLED],
            [OrderStatus::CANCELLED, OrderStatus::NEW],
            [OrderStatus::NEW, OrderStatus::NEW],
        ];
    }
}
