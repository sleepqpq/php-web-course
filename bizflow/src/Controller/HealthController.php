<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    #[Route('/health', name: 'app_health', methods: ['GET'])]
    public function health(Connection $connection, LoggerInterface $logger): JsonResponse
    {
        try {
            $connection->executeQuery('SELECT 1')->fetchOne();
        } catch (\Throwable $exception) {
            // Do not log DSN, exception message, filesystem paths or credentials.
            $logger->error('Health check: database query failed.', ['exception_class' => $exception::class]);
            $response = $this->json([
                'status' => 'degraded',
                'checks' => ['application' => 'ok', 'database' => 'error'],
            ], Response::HTTP_SERVICE_UNAVAILABLE);
            $response->headers->set('Cache-Control', 'no-store');
            return $response;
        }
        $response = $this->json([
            'status' => 'ok',
            'checks' => ['application' => 'ok', 'database' => 'ok'],
        ]);
        $response->headers->set('Cache-Control', 'no-store');
        return $response;
    }
}
