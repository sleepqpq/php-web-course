<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\SalesOrder;

interface DiscountPolicyInterface
{
    public function getCode(): string;

    public function supports(SalesOrder $order): bool;

    public function getDiscountPercent(SalesOrder $order): float;
}
