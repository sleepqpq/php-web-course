<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SalesOrder;
use App\Model\PricingResult;

final class PricingService
{
    /**
     * @param iterable<DiscountPolicyInterface> $policies
     */
    public function __construct(
        private readonly iterable $policies,
        private readonly float $maxDiscountPercent = 30.0,
    ) {
    }

    public function calculate(SalesOrder $order, ?int $subtotalCents = null): PricingResult
    {
        $subtotal = $subtotalCents ?? $order->totalBeforeDiscountCents();
        $rawDiscount = 0.0;
        $applied = [];

        foreach ($this->policies as $policy) {
            if ($policy->supports($order)) {
                $percent = max(0.0, $policy->getDiscountPercent($order));
                if ($percent > 0.0) {
                    $rawDiscount += $percent;
                    $applied[] = $policy->getCode();
                }
            }
        }

        $cap = max(0.0, min(100.0, $this->maxDiscountPercent));
        $effectiveDiscount = min($rawDiscount, $cap);
        $discountCents = (int) round($subtotal * ($effectiveDiscount / 100.0));
        $finalCents = max(0, $subtotal - $discountCents);

        return new PricingResult(
            subtotalCents: $subtotal,
            discountPercent: $effectiveDiscount,
            discountCents: $discountCents,
            finalCents: $finalCents,
            appliedPolicies: $applied,
        );
    }

    public function getMaxDiscountPercent(): float
    {
        return $this->maxDiscountPercent;
    }
}
