<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Customer;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Model\PricingResult;
use Doctrine\ORM\EntityManagerInterface;

final class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderNumberGenerator $orderNumberGenerator,
        private readonly PricingService $pricingService,
    ) {
    }

    public function createOrder(Customer $customer, Product $product, int $quantity, ?User $createdBy = null): SalesOrder
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Количество товара должно быть не меньше 1.');
        }

        $order = new SalesOrder(
            customer: $customer,
            orderNumber: $this->orderNumberGenerator->generate(),
            status: OrderStatus::NEW->value,
            createdBy: $createdBy,
        );

        $item = new OrderItem($product, $quantity, $product->getPriceCents(), $product->getCostCents());
        $order->addItem($item);

        $this->entityManager->persist($item);
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }

    public function replaceSingleItem(SalesOrder $order, Customer $customer, Product $product, int $quantity): void
    {
        if ($order->getStatus() !== OrderStatus::NEW->value || $order->getItems()->count() !== 1 || $quantity < 1) {
            throw new \DomainException('Редактировать можно только новую заявку с одной позицией.');
        }

        $oldItem = $order->getItems()->first();
        if ($oldItem instanceof OrderItem) {
            $order->removeItem($oldItem);
            $oldItem->getProduct()->removeOrderItem($oldItem);
            $this->entityManager->remove($oldItem);
        }

        $order->setCustomer($customer);
        $newItem = new OrderItem($product, $quantity, $product->getPriceCents(), $product->getCostCents());
        $order->addItem($newItem);

        $this->entityManager->persist($newItem);
        $this->entityManager->flush();
    }

    public function addItem(SalesOrder $order, Product $product, int $quantity): OrderItem
    {
        if ($order->getStatus() !== OrderStatus::NEW->value) {
            throw new \DomainException('Добавлять позиции можно только в новую заявку.');
        }
        if (!$product->isActive()) {
            throw new \DomainException('Нельзя добавить отключённый товар.');
        }
        if ($quantity < 1 || $quantity > 1000) {
            throw new \InvalidArgumentException('Количество должно быть от 1 до 1000.');
        }

        $item = new OrderItem($product, $quantity, $product->getPriceCents(), $product->getCostCents());
        $order->addItem($item);
        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $item;
    }

    public function changeStatus(SalesOrder $order, OrderStatus $targetStatus): void
    {
        $currentStatus = OrderStatus::from($order->getStatus());
        $currentStatus->assertTransitionTo($targetStatus);

        $order->setStatus($targetStatus->value);
        $this->entityManager->flush();
    }

    public function deleteOrder(SalesOrder $order): void
    {
        foreach ($order->getItems() as $item) {
            $item->getProduct()->removeOrderItem($item);
            $order->removeItem($item);
            $this->entityManager->remove($item);
        }

        $this->entityManager->remove($order);
        $this->entityManager->flush();
    }

    public function calculatePricing(SalesOrder $order): PricingResult
    {
        return $this->pricingService->calculate($order);
    }
}
