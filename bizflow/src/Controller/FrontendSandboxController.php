<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class FrontendSandboxController extends AbstractController
{
    #[Route('/sandbox/ajax', name: 'sandbox_ajax', methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    public function index(): Response
    {
        $response = $this->render('sandbox/ajax.html.twig');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
