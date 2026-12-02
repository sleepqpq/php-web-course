<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function index(Request $request, CustomerRepository $customers, SalesOrderRepository $orders, ProductRepository $products): Response
    {
        $allowed = ['7d', '30d', '90d', 'all'];
        if ($request->query->has('period')) {
            $raw = $request->query->get('period');
            $request->getSession()->set('dashboard.last_period', is_string($raw) && in_array($raw, $allowed, true) ? $raw : 'all');
        }
        $period = $request->getSession()->get('dashboard.last_period', 'all');
        if (!is_string($period) || !in_array($period, $allowed, true)) { $period = 'all'; }
        $from = match ($period) { '7d' => new \DateTimeImmutable('-7 days'), '30d' => new \DateTimeImmutable('-30 days'), '90d' => new \DateTimeImmutable('-90 days'), default => null };
        $revenue = 0; $count = 0;
        foreach ($orders->findOrderRevenueRows($from) as $row) { $revenue += (int) $row['subtotalCents']; ++$count; }
        $stats = [
            'customer_count' => $customers->countAll(), 'active_customer_count' => $customers->countActive(),
            'order_count' => $count, 'revenue_cents' => $revenue,
            'average_order_cents' => $count > 0 ? intdiv($revenue, $count) : 0,
            'top_customers' => $customers->findTopByRevenue(5, $from),
            'top_products' => $products->findTopSellingProducts(5, $from),
        ];
        return $this->render('dashboard/index.html.twig', ['stats' => $stats, 'period' => $period, 'periods' => ['7d' => '7 дней', '30d' => '30 дней', '90d' => '90 дней', 'all' => 'Всё время']]);
    }
}
