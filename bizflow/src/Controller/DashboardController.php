<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    private const PERIODS = [
        '7d' => '7 дней',
        '30d' => '30 дней',
        '90d' => '90 дней',
        'all' => 'Всё время',
    ];

    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {
    }

    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        $rawQueryPeriod = $request->query->has('period') ? $request->query->get('period') : null;
        $period = $this->dashboardService->resolvePeriod(
            $rawQueryPeriod,
            $session->get('dashboard.last_period', 'all'),
        );

        if ($request->query->has('period')) {
            $session->set('dashboard.last_period', $period);
        }

        $stats = $this->dashboardService->buildStats($period);

        return $this->render('dashboard/index.html.twig', [
            'stats' => $stats,
            'period' => $period,
            'periods' => self::PERIODS,
        ]);
    }
}
