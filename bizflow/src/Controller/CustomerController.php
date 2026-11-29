<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\CustomerDemoType;
use App\Form\CustomerType;
use App\Model\CustomerDemoInput;
use App\Model\CustomerInput;
use App\Service\CustomerSessionRepository;
use App\Service\DemoDataProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\UnicodeString;

final class CustomerController extends AbstractController
{
    #[Route('/customers', name: 'app_customer_index', methods: ['GET'])]
    public function index(Request $request, CustomerSessionRepository $customerRepository): Response
    {
        $customers = $customerRepository->all($request->getSession());
        $search = $request->query->get('search', '');
        $search = is_string($search) ? trim($search) : '';
        $requestedSort = $request->query->get('sort', 'name');

        // Сортировать разрешено только по двум явно перечисленным полям.
        $sort = is_string($requestedSort) && in_array($requestedSort, ['name', 'email'], true)
            ? $requestedSort
            : 'name';

        if ($search !== '') {
            $needle = (new UnicodeString($search))->lower()->toString();
            $customers = array_values(array_filter(
                $customers,
                static function (array $customer) use ($needle): bool {
                    foreach (['name', 'email', 'phone', 'company'] as $field) {
                        $value = (new UnicodeString((string) ($customer[$field] ?? '')))->lower()->toString();
                        if (str_contains($value, $needle)) {
                            return true;
                        }
                    }

                    return false;
                },
            ));
        }

        usort(
            $customers,
            static function (array $left, array $right) use ($sort): int {
                $leftValue = (new UnicodeString((string) ($left[$sort] ?? '')))->lower()->toString();
                $rightValue = (new UnicodeString((string) ($right[$sort] ?? '')))->lower()->toString();

                return strcmp($leftValue, $rightValue);
            },
        );

        return $this->render('customer/index.html.twig', [
            'customers' => $customers,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    #[Route('/customers/new', name: 'app_customer_new', methods: ['GET', 'POST'])]
    public function new(Request $request, CustomerSessionRepository $customerRepository): Response
    {
        $input = new CustomerInput();
        $form = $this->createForm(CustomerType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $customer = $customerRepository->create($request->getSession(), $input);
            $this->addFlash('success', sprintf('Сотрудник «%s» добавлен.', $customer['name']));

            return $this->redirectToRoute('app_customer_show', ['id' => $customer['id']]);
        }

        $statusCode = $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK;

        return $this->render('customer/new.html.twig', [
            'form' => $form->createView(),
        ], new Response(status: $statusCode));
    }

    #[Route(
        '/customers/{id}/edit',
        name: 'app_customer_edit',
        requirements: ['id' => '[1-9][0-9]*'],
        methods: ['GET', 'POST'],
    )]
    public function edit(
        string $id,
        Request $request,
        CustomerSessionRepository $customerRepository,
    ): Response {
        $customerId = (int) $id;
        $session = $request->getSession();
        $customer = $customerRepository->find($session, $customerId);

        if ($customer === null) {
            throw $this->createNotFoundException('Сотрудник не найден.');
        }

        $input = CustomerInput::fromCustomer($customer);
        $form = $this->createForm(CustomerType::class, $input);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $updatedCustomer = $customerRepository->update($session, $customerId, $input);
            if ($updatedCustomer === null) {
                throw $this->createNotFoundException('Сотрудник не найден.');
            }

            $this->addFlash('success', sprintf('Данные сотрудника «%s» обновлены.', $updatedCustomer['name']));

            return $this->redirectToRoute('app_customer_show', ['id' => $customerId]);
        }

        $statusCode = $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK;

        return $this->render('customer/edit.html.twig', [
            'customer' => $customer,
            'form' => $form->createView(),
        ], new Response(status: $statusCode));
    }

    #[Route(
        '/customers/{id}',
        name: 'app_customer_show',
        requirements: ['id' => '[1-9][0-9]*'],
        methods: ['GET'],
    )]
    public function show(
        string $id,
        Request $request,
        CustomerSessionRepository $customerRepository,
        DemoDataProvider $dataProvider,
    ): Response {
        $customerId = (int) $id;
        $customer = $customerRepository->find($request->getSession(), $customerId);

        if ($customer === null) {
            throw $this->createNotFoundException('Сотрудник не найден.');
        }

        return $this->render('customer/show.html.twig', [
            'customer' => $customer,
            'orders' => $dataProvider->getOrdersForCustomer($customerId),
        ]);
    }

    /** Демонстрация из ЛР-03 сохранена отдельно: данные формы не сохраняются. */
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
