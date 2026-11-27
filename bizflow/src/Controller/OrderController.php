<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    #[Route('/orders', name: 'app_order_index', methods: ['GET'])]
    public function index(DemoDataProvider $dataProvider): Response
    {
        return $this->render('order/index.html.twig', [
            'orders_with_customers' => $dataProvider->getOrdersWithCustomers(),
        ]);
    }

    #[Route(
        '/orders/{id}',
        name: 'app_order_show',
        requirements: ['id' => '[1-9][0-9]*'],
        methods: ['GET'],
    )]
    public function show(string $id, DemoDataProvider $dataProvider): Response
    {
        $order = $dataProvider->getOrder((int) $id);

        if ($order === null) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }

        return $this->render('order/show.html.twig', [
            'order' => $order,
            'customer' => $dataProvider->getCustomerForOrder($order['customer_id']),
        ]);
    }
}
