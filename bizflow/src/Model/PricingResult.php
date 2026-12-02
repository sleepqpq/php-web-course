<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PricingResult
{
    /**
     * @param list<string> $appliedPolicies
     */
    public function __construct(
        public int $subtotalCents,
        public float $discountPercent,
        public int $discountCents,
        public int $finalCents,
        public array $appliedPolicies = [],
    ) {
    }
}
