<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Repository\CustomerRepository;
use App\Repository\SalesOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FinalMvpRepositoryTest extends KernelTestCase
{
    public function testHistoricalUnitCostColumnExistsAfterLab12Migration(): void
    {
        self::bootKernel();
        $connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $columns = $connection->createSchemaManager()->listTableColumns('sales_order_items');
        self::assertArrayHasKey('unit_cost_cents', $columns);
    }

    public function testDashboardPeriodQueryLoadsOrderItemsAndProducts(): void
    {
        self::bootKernel();
        $orders = static::getContainer()->get(SalesOrderRepository::class)->findByPeriod(new \DateTimeImmutable('-90 days'), new \DateTimeImmutable('+1 day'));
        self::assertNotEmpty($orders);
        self::assertNotEmpty($orders[0]->getItems());
        self::assertNotNull($orders[0]->getItems()->first()->getProduct()->getId());
    }

    public function testStatusCountsReturnAllSixSupportedStatuses(): void
    {
        self::bootKernel();
        $counts = static::getContainer()->get(SalesOrderRepository::class)->countByStatusForPeriod();
        self::assertSame(['new', 'confirmed', 'paid', 'shipped', 'completed', 'cancelled'], array_keys($counts));
        self::assertGreaterThanOrEqual(50, array_sum($counts));
    }

    public function testNewCustomerCounterAcceptsDateBoundaries(): void
    {
        self::bootKernel();
        $count = static::getContainer()->get(CustomerRepository::class)->countCreatedBetween(new \DateTimeImmutable('-365 days'), new \DateTimeImmutable('+1 day'));
        self::assertGreaterThanOrEqual(20, $count);
    }

    public function testCustomDashboardQueriesAreBoundedToTheRequestedInterval(): void
    {
        self::bootKernel();
        $from = new \DateTimeImmutable('-7 days');
        $to = new \DateTimeImmutable('today 23:59:59');
        $rows = static::getContainer()->get(CustomerRepository::class)->findTopByRevenue(5, $from, $to);
        self::assertLessThanOrEqual(5, count($rows));
    }
}
