<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Customer;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Service\DiscountPolicyInterface;
use App\Service\PricingService;
use App\Service\RegularDiscountPolicy;
use App\Service\VipCustomerDiscountPolicy;
use App\Service\VolumeDiscountPolicy;
use PHPUnit\Framework\TestCase;

final class PricingServiceTest extends TestCase
{
    public function testRegularDiscountPolicy(): void
    {
        $customer = new Customer();
        $customer->setName('Regular')->setEmail('regular@example.com')->setActive(true)->setVip(false);
        $order = new SalesOrder($customer, 'ORD-REG-1');

        $policy = new RegularDiscountPolicy();

        $this->assertTrue($policy->supports($order));
        $this->assertSame(5.0, $policy->getDiscountPercent($order));
    }

    public function testVolumeDiscountPolicy(): void
    {
        $customer = new Customer();
        $customer->setName('Bulk')->setEmail('bulk@example.com');
        $product = new Product();
        $product->setSku('SKU-BULK')->setName('Item')->setPriceCents(20000);

        $order = new SalesOrder($customer, 'ORD-VOL-1');
        $order->addItem(new OrderItem($product, 6, 20000));

        $policy = new VolumeDiscountPolicy(100000, 10.0);

        $this->assertTrue($policy->supports($order));
        $this->assertSame(10.0, $policy->getDiscountPercent($order));
    }

    public function testVipCustomerDiscountPolicy(): void
    {
        $vipCustomer = new Customer();
        $vipCustomer->setName('VIP')->setEmail('vip@example.com')->setVip(true);
        $vipOrder = new SalesOrder($vipCustomer, 'ORD-VIP-1');

        $standardCustomer = new Customer();
        $standardCustomer->setName('Std')->setEmail('std@example.com')->setVip(false);
        $standardOrder = new SalesOrder($standardCustomer, 'ORD-VIP-2');

        $policy = new VipCustomerDiscountPolicy(15.0);

        $this->assertTrue($policy->supports($vipOrder));
        $this->assertSame(15.0, $policy->getDiscountPercent($vipOrder));
        $this->assertFalse($policy->supports($standardOrder));
    }

    public function testPricingServiceCapsDiscountAtBusinessMaxDiscount30(): void
    {
        $customer = new Customer();
        $customer->setName('VIP Bulk')->setEmail('vipbulk@example.com')->setActive(true)->setVip(true);
        $product = new Product();
        $product->setSku('SKU-CAP')->setName('Server')->setPriceCents(50000);

        $order = new SalesOrder($customer, 'ORD-CAP-1');
        $order->addItem(new OrderItem($product, 5, 50000));

        $service = new PricingService([
            new RegularDiscountPolicy(),
            new VolumeDiscountPolicy(100000, 10.0),
            new VipCustomerDiscountPolicy(25.0),
        ], 30.0);

        $result = $service->calculate($order);

        $this->assertSame(250000, $result->subtotalCents);
        $this->assertSame(30.0, $result->discountPercent);
        $this->assertSame(75000, $result->discountCents);
        $this->assertSame(175000, $result->finalCents);
    }

    public function testPricingServiceWithStubPolicies(): void
    {
        $customer = new Customer();
        $customer->setName('StubUser')->setEmail('stub@example.com');
        $order = new SalesOrder($customer, 'ORD-STUB-1');

        $stubA = $this->createStub(DiscountPolicyInterface::class);
        $stubA->method('getCode')->willReturn('stub_a');
        $stubA->method('supports')->willReturn(true);
        $stubA->method('getDiscountPercent')->willReturn(12.0);

        $stubB = $this->createStub(DiscountPolicyInterface::class);
        $stubB->method('getCode')->willReturn('stub_b');
        $stubB->method('supports')->willReturn(false);
        $stubB->method('getDiscountPercent')->willReturn(50.0);

        $service = new PricingService([$stubA, $stubB], 30.0);
        $result = $service->calculate($order, 10000);

        $this->assertSame(12.0, $result->discountPercent);
        $this->assertSame(1200, $result->discountCents);
        $this->assertSame(8800, $result->finalCents);
        $this->assertSame(['stub_a'], $result->appliedPolicies);
    }
}
