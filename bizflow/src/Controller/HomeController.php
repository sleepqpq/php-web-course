<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\CustomerSessionRepository;
use App\Service\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function dashboard(
        Request $request,
        DemoDataProvider $dataProvider,
        CustomerSessionRepository $customerRepository,
    ): Response {
        $stats = $dataProvider->getDashboardStats();
        $stats['customer_count'] = count($customerRepository->all($request->getSession()));

        return $this->render('dashboard/index.html.twig', [
            'stats' => $stats,
        ]);
    }

    /** Маршрут подключён из config/routes/extra.php. */
    public function about(): Response
    {
        return $this->render('home/about.html.twig');
    }

    /** Маршрут подключён из config/routes/extra.yaml. */
    public function supportInfo(): JsonResponse
    {
        return $this->json([
            'application' => 'BizFlow',
            'purpose' => 'Учёт и обработка заявок сотрудников в техническую поддержку',
            'route_source' => 'YAML',
        ]);
    }
}
