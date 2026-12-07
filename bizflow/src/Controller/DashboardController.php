<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MANAGER')]
final class DashboardController extends AbstractController
{
    private const PERIODS = ['7d' => '7 дней', '30d' => '30 дней', '90d' => '90 дней', 'all' => 'Всё время', 'custom' => 'Произвольный период'];

    public function __construct(private readonly DashboardService $dashboardService) {}

    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        $rawPeriod = $request->query->has('period') ? $request->query->get('period') : null;
        $period = $this->dashboardService->resolvePeriod($rawPeriod, $session->get('dashboard.last_period', 'all'));
        if ($request->query->has('period')) { $session->set('dashboard.last_period', $period); }
        $from = null;
        $to = null;
        if ($period === 'custom') {
            $from = $this->parseDate($request->query->get('from'));
            $toDate = $this->parseDate($request->query->get('to'));
            if ($from === null || $toDate === null || $from > $toDate) {
                return new Response('Для произвольного периода укажите корректные даты начала и окончания.', Response::HTTP_BAD_REQUEST);
            }
            $to = $toDate->setTime(23, 59, 59);
        }
        return $this->render('dashboard/index.html.twig', [
            'stats' => $this->dashboardService->buildStats($period, $from, $to),
            'period' => $period,
            'periods' => self::PERIODS,
            'from_date' => $from?->format('Y-m-d') ?? '',
            'to_date' => $to?->format('Y-m-d') ?? '',
        ]);
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) { return null; }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) { return null; }
        return $date;
    }
}
