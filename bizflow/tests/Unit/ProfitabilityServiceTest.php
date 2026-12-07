<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\OrderItem;
use App\Entity\Product;
use App\Model\PricingResult;
use App\Service\ProfitabilityService;
use PHPUnit\Framework\TestCase;

final class ProfitabilityServiceTest extends TestCase
{
    private ProfitabilityService $service;

    protected function setUp(): void
    {
        $this->service = new ProfitabilityService();
    }

    public function testMoneyParserConvertsDecimalAndCommaNotationToCents(): void
    {
        self::assertSame(12345, $this->service->parseMoneyToCents('123.45'));
        self::assertSame(12345, $this->service->parseMoneyToCents('123,45'));
        self::assertSame(100, $this->service->parseMoneyToCents('1'));
    }

    public function testNoDiscountKeepsTheOriginalGrossProfit(): void
    {
        $result = $this->service->simulate(10, 10000, 6000, 0);
        self::assertSame(100000, $result['baseline']['revenue_cents']);
        self::assertSame(40000, $result['baseline']['gross_profit_cents']);
        self::assertSame(40000, $result['discounted']['gross_profit_cents']);
        self::assertSame(10, $result['required_volume']);
    }

    public function testDiscountScenarioCalculatesRevenueCostProfitAndMargin(): void
    {
        $result = $this->service->simulate(10, 10000, 6000, 10);
        self::assertSame(90000, $result['discounted']['revenue_cents']);
        self::assertSame(10000, $result['discounted']['discount_cents']);
        self::assertSame(60000, $result['discounted']['cost_cents']);
        self::assertSame(30000, $result['discounted']['gross_profit_cents']);
        self::assertEqualsWithDelta(33.3333, $result['discounted']['gross_margin_percent'], 0.001);
    }

    public function testRequiredSalesVolumeUsesCeilingToPreserveOriginalProfit(): void
    {
        $result = $this->service->simulate(10, 10000, 6000, 10);
        self::assertSame(14, $result['required_volume']);
        self::assertSame(4, $result['additional_volume']);
        self::assertEqualsWithDelta(40.0, $result['required_growth_percent'], 0.0001);
    }

    public function testNoVolumeCanCompensateWhenDiscountedUnitProfitIsZeroOrNegative(): void
    {
        $result = $this->service->simulate(10, 10000, 9000, 100);
        self::assertNull($result['required_volume']);
        self::assertNull($result['additional_volume']);
        self::assertNull($result['required_growth_percent']);
    }

    public function testFullDiscountHasZeroRevenueAndZeroMarginWithoutDivisionByZero(): void
    {
        $result = $this->service->simulate(5, 12000, 0, 100);
        self::assertSame(0, $result['discounted']['revenue_cents']);
        self::assertSame(0.0, $result['discounted']['gross_margin_percent']);
    }

    public function testRejectsInvalidInputs(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->simulate(0, 10000, 6000, 10);
    }

    public function testRejectsCostAbovePriceAndDiscountAboveOneHundred(): void
    {
        try {
            $this->service->simulate(1, 10000, 10001, 0);
            self::fail('Cost greater than price must be rejected.');
        } catch (\InvalidArgumentException) {
            self::assertTrue(true);
        }
        $this->expectException(\InvalidArgumentException::class);
        $this->service->simulate(1, 10000, 5000, 101);
    }

    public function testOrderCalculationUsesHistoricalUnitCostSnapshots(): void
    {
        $product = (new Product())->setName('Disk')->setSku('DISK-01')->setCostCents(7000)->setPriceCents(12000);
        $item = new OrderItem($product, 2, 10000, 6000);
        $pricing = new PricingResult(20000, 10.0, 2000, 18000);
        $metrics = $this->service->calculateOrder($pricing, [$item]);
        self::assertSame(18000, $metrics['revenue_cents']);
        self::assertSame(12000, $metrics['cost_cents']);
        self::assertSame(6000, $metrics['gross_profit_cents']);
        self::assertEqualsWithDelta(33.3333, $metrics['gross_margin_percent'], 0.001);
    }

    public function testRejectsMoneyWithMoreThanTwoDecimalsOrThousandsSeparators(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->parseMoneyToCents('1 000,123');
    }
}
