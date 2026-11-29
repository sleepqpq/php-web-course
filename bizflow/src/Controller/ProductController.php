<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Показывает работы и услуги, встречающиеся в позициях демонстрационных заявок. */
final class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_product_index', methods: ['GET'])]
    public function index(DemoDataProvider $dataProvider): Response
    {
        return $this->render('product/index.html.twig', [
            'products' => $dataProvider->getWorkCatalog(),
        ]);
    }
}
