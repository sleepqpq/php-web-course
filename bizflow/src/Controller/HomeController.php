<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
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
