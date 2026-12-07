<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\OrderStatus;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;

final class DashboardService
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly SalesOrderRepository $orders,
        private readonly ProductRepository $products,
        private readonly OrderService $orderService,
        private readonly ProfitabilityService $profitabilityService,
    ) {
    }

    public function resolvePeriod(mixed $requestedPeriod, mixed $sessionPeriod): string
    {
        $allowed = ['7d', '30d', '90d', 'all', 'custom'];
        $candidate = is_string($requestedPeriod) ? $requestedPeriod : (is_string($sessionPeriod) ? $sessionPeriod : 'all');
        return in_array($candidate, $allowed, true) ? $candidate : 'all';
    }

    /** @return array<string, mixed> */
    public function buildStats(string $period, ?\DateTimeImmutable $customFrom = null, ?\DateTimeImmutable $customTo = null): array
    {
        $normalized = $this->resolvePeriod($period, 'all');
        $from = match ($normalized) {
            '7d' => new \DateTimeImmutable('-7 days'),
            '30d' => new \DateTimeImmutable('-30 days'),
            '90d' => new \DateTimeImmutable('-90 days'),
            'custom' => $customFrom,
            default => null,
        };
        $to = $normalized === 'custom' ? $customTo : null;
        $revenue = 0;
        $cost = 0;
        $profit = 0;
        $orderCount = 0;
        foreach ($this->orders->findByPeriod($from, $to) as $order) {
            if ($order->getStatus() === OrderStatus::CANCELLED->value) { continue; }
            $pricing = $this->orderService->calculatePricing($order);
            $metrics = $this->profitabilityService->calculateOrder($pricing, $order->getItems());
            $revenue += $metrics['revenue_cents'];
            $cost += $metrics['cost_cents'];
            $profit += $metrics['gross_profit_cents'];
            ++$orderCount;
        }
        return [
            'customer_count' => $this->customers->countAll(),
            'active_customer_count' => $this->customers->countActive(),
            'new_customer_count' => $this->customers->countCreatedBetween($from, $to),
            'order_count' => $orderCount,
            'revenue_cents' => $revenue,
            'cost_cents' => $cost,
            'gross_profit_cents' => $profit,
            'gross_margin_percent' => $revenue > 0 ? ($profit / $revenue) * 100 : 0.0,
            'average_order_cents' => $orderCount > 0 ? intdiv($revenue, $orderCount) : 0,
            'top_customers' => $this->customers->findTopByRevenue(5, $from, $to),
            'top_products' => $this->products->findTopSellingProducts(5, $from, $to),
            'status_counts' => $this->orders->countByStatusForPeriod($from, $to),
        ];
    }
}
