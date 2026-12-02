<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SalesOrder;

final class VolumeDiscountPolicy implements DiscountPolicyInterface
{
    public function __construct(
        private readonly int $thresholdCents = 100000,
        private readonly float $discountPercent = 10.0,
    ) {
    }

    public function getCode(): string
    {
        return 'volume';
    }

    public function supports(SalesOrder $order): bool
    {
        $totalCents = $order->totalBeforeDiscountCents();
        $totalQuantity = 0;
        foreach ($order->getItems() as $item) {
            $totalQuantity += $item->getQuantity();
        }

        return $totalCents >= $this->thresholdCents || $totalQuantity >= 10;
    }

    public function getDiscountPercent(SalesOrder $order): float
    {
        return $this->discountPercent;
    }
}
