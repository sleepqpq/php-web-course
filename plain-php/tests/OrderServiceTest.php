<?php

declare(strict_types=1);

namespace Tests;

use App\Repository\OrderRepositoryInterface;
use App\Service\OrderService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OrderServiceTest extends TestCase
{
    public function testServiceCalculatesOrderTotalAndDelegatesPersistence(): void
    {
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->expects(self::once())
            ->method('createWithItems')
            ->with(
                4,
                'new',
                3500,
                [
                    ['title' => 'Диагностика', 'quantity' => 2, 'price_cents' => 1000],
                    ['title' => 'Настройка ПО', 'quantity' => 1, 'price_cents' => 1500],
                ]
            )
            ->willReturn(42);

        $service = new OrderService($repository);
        $id = $service->create(4, 'new', [
            ['title' => ' Диагностика ', 'quantity' => 2, 'price_cents' => 1000],
            ['title' => 'Настройка ПО', 'quantity' => 1, 'price_cents' => 1500],
        ]);

        self::assertSame(42, $id);
    }

    public function testServiceRejectsEmptyItems(): void
    {
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->expects(self::never())->method('createWithItems');

        $this->expectException(InvalidArgumentException::class);
        (new OrderService($repository))->create(1, 'new', []);
    }

    public function testServiceRejectsInvalidQuantity(): void
    {
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->expects(self::never())->method('createWithItems');

        $this->expectException(InvalidArgumentException::class);
        (new OrderService($repository))->create(1, 'new', [
            ['title' => 'Диагностика', 'quantity' => 0, 'price_cents' => 100],
        ]);
    }
}
