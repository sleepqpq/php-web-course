<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\CustomerDemoType;
use App\Model\CustomerDemoInput;
use App\Service\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CustomerController extends AbstractController
{
    #[Route('/customers', name: 'app_customer_index', methods: ['GET'])]
    public function index(DemoDataProvider $dataProvider): Response
    {
        return $this->render('customer/index.html.twig', [
            'customers' => $dataProvider->getCustomers(),
        ]);
    }

    #[Route(
        '/customers/{id}',
        name: 'app_customer_show',
        requirements: ['id' => '[1-9][0-9]*'],
        methods: ['GET'],
    )]
    public function show(string $id, DemoDataProvider $dataProvider): Response
    {
        $customerId = (int) $id;
        $customer = $dataProvider->getCustomer($customerId);

        if ($customer === null) {
            throw $this->createNotFoundException('Сотрудник не найден.');
        }

        return $this->render('customer/show.html.twig', [
            'customer' => $customer,
            'orders' => $dataProvider->getOrdersForCustomer($customerId),
        ]);
    }

    /** Демонстрация Symfony Forms и Validator; данные не сохраняются в БД. */
    #[Route('/demo/customer-form', name: 'app_customer_demo_form', methods: ['GET', 'POST'])]
    public function demoForm(Request $request): Response
    {
        $input = new CustomerDemoInput();
        $form = $this->createForm(CustomerDemoType::class, $input);
        $form->handleRequest($request);

        $validatedData = null;
        $statusCode = Response::HTTP_OK;

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $validatedData = [
                    'name' => $input->name,
                    'email' => $input->email,
                ];
            } else {
                $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            }
        }

        return $this->render('customer/demo_form.html.twig', [
            'form' => $form,
            'validated_data' => $validatedData,
        ], new Response(status: $statusCode));
    }
}
