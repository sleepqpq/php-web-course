<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SalesOrder;

final class VipCustomerDiscountPolicy implements DiscountPolicyInterface
{
    public function __construct(
        private readonly float $discountPercent = 15.0,
    ) {
    }

    public function getCode(): string
    {
        return 'vip_customer';
    }

    public function supports(SalesOrder $order): bool
    {
        return $order->getCustomer()->isVip();
    }

    public function getDiscountPercent(SalesOrder $order): float
    {
        return $this->discountPercent;
    }
}
