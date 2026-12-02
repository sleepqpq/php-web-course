<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;

final class DashboardService
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly SalesOrderRepository $orders,
        private readonly ProductRepository $products,
    ) {
    }

    public function resolvePeriod(mixed $requestedPeriod, mixed $sessionPeriod): string
    {
        $allowed = ['7d', '30d', '90d', 'all'];
        $candidate = is_string($requestedPeriod) ? $requestedPeriod : (is_string($sessionPeriod) ? $sessionPeriod : 'all');

        return in_array($candidate, $allowed, true) ? $candidate : 'all';
    }

    /**
     * @return array<string, mixed>
     */
    public function buildStats(string $period): array
    {
        $normalizedPeriod = $this->resolvePeriod($period, 'all');
        $from = match ($normalizedPeriod) {
            '7d' => new \DateTimeImmutable('-7 days'),
            '30d' => new \DateTimeImmutable('-30 days'),
            '90d' => new \DateTimeImmutable('-90 days'),
            default => null,
        };

        $revenue = 0;
        $count = 0;
        foreach ($this->orders->findOrderRevenueRows($from) as $row) {
            $revenue += (int) $row['subtotalCents'];
            ++$count;
        }

        return [
            'customer_count' => $this->customers->countAll(),
            'active_customer_count' => $this->customers->countActive(),
            'order_count' => $count,
            'revenue_cents' => $revenue,
            'average_order_cents' => $count > 0 ? intdiv($revenue, $count) : 0,
            'top_customers' => $this->customers->findTopByRevenue(5, $from),
            'top_products' => $this->products->findTopSellingProducts(5, $from),
        ];
    }
}
