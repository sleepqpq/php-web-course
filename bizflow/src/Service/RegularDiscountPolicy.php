<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SalesOrder;

final class RegularDiscountPolicy implements DiscountPolicyInterface
{
    public function getCode(): string
    {
        return 'regular';
    }

    public function supports(SalesOrder $order): bool
    {
        return $order->getCustomer()->isActive();
    }

    public function getDiscountPercent(SalesOrder $order): float
    {
        return 5.0;
    }
}
