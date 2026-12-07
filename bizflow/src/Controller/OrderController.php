<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\OrderItem;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Form\OrderCreateType;
use App\Form\OrderItemAddType;
use App\Model\AddOrderItemInput;
use App\Model\CreateOrderInput;
use App\Repository\SalesOrderRepository;
use App\Security\SalesOrderVoter;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    private const STATUSES = [
        'new' => 'Новая',
        'confirmed' => 'Подтверждена',
        'paid' => 'Оплачена',
        'shipped' => 'Передана в работу',
        'completed' => 'Завершена',
        'cancelled' => 'Отменена',
    ];

    public function __construct(
        private readonly OrderService $orderService,
        private readonly \App\Service\ProfitabilityService $profitabilityService,
    ) {
    }

    #[Route('/orders', name: 'app_order_index', methods: ['GET'])]
    public function index(Request $request, SalesOrderRepository $repository): Response
    {
        $allowed = array_keys(self::STATUSES);
        $raw = $request->query->get('status');
        if ($request->query->has('status')) {
            $status = is_string($raw) && in_array($raw, $allowed, true) ? $raw : '';
            $request->getSession()->set('orders.last_status', $status);
        } else {
            $saved = $request->getSession()->get('orders.last_status', '');
            $status = is_string($saved) && in_array($saved, [...$allowed, ''], true) ? $saved : '';
        }
        $pagination = $repository->findPaginatedByStatus($status !== '' ? $status : null, $request->query->getInt('page', 1), 10);

        return $this->render('order/index.html.twig', [
            'pagination' => $pagination,
            'selected_status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    #[Route('/orders/new', name: 'app_order_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $input = new CreateOrderInput();
        $form = $this->createForm(OrderCreateType::class, $input);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $input->customer !== null && $input->product !== null) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $order = $this->orderService->createOrder($input->customer, $input->product, $input->quantity, $user);
            $this->addFlash('success', sprintf('Заявка %s создана.', $order->getOrderNumber()));

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        return $this->render('order/new.html.twig', ['form' => $form->createView()], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/orders/{id}', name: 'app_order_show', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    public function show(int $id, SalesOrderRepository $repository): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::VIEW, $order);

        $addItemView = null;
        if ($order->getStatus() === OrderStatus::NEW->value && $this->isGranted(SalesOrderVoter::EDIT, $order)) {
            $addItemView = $this->createForm(OrderItemAddType::class, new AddOrderItemInput(), [
                'action' => $this->generateUrl('app_order_add_item', ['id' => $id]),
                'method' => 'POST',
            ])->createView();
        }
        $pricing = $this->orderService->calculatePricing($order);
        $profitability = $this->profitabilityService->calculateOrder($pricing, $order->getItems());

        return $this->render('order/show.html.twig', [
            'order' => $order,
            'statuses' => self::STATUSES,
            'pricing' => $pricing,
            'profitability' => $profitability,
            'add_item_form' => $addItemView,
        ]);
    }

    #[Route('/orders/{id}/edit', name: 'app_order_edit', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, SalesOrderRepository $repository): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::EDIT, $order);
        if ($order->getStatus() !== OrderStatus::NEW->value || $order->getItems()->count() !== 1) {
            throw $this->createAccessDeniedException('Редактировать можно только новую заявку с одной позицией.');
        }

        $oldItem = $order->getItems()->first();
        if (!$oldItem instanceof OrderItem) {
            throw $this->createNotFoundException('Позиция заявки не найдена.');
        }

        $input = new CreateOrderInput();
        $input->customer = $order->getCustomer();
        $input->product = $oldItem->getProduct();
        $input->quantity = $oldItem->getQuantity();
        $form = $this->createForm(OrderCreateType::class, $input);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $input->customer !== null && $input->product !== null) {
            $this->orderService->replaceSingleItem($order, $input->customer, $input->product, $input->quantity);
            $this->addFlash('success', 'Заявка обновлена; цена зафиксирована на момент сохранения.');

            return $this->redirectToRoute('app_order_show', ['id' => $id]);
        }

        return $this->render('order/edit.html.twig', ['order' => $order, 'form' => $form->createView()], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/orders/{id}/items', name: 'app_order_add_item', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function addItem(int $id, Request $request, SalesOrderRepository $repository): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::EDIT, $order);
        if ($order->getStatus() !== OrderStatus::NEW->value) {
            throw $this->createAccessDeniedException('Нельзя изменять состав подтверждённой заявки.');
        }
        $input = new AddOrderItemInput();
        $form = $this->createForm(OrderItemAddType::class, $input);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $input->product !== null) {
            try {
                $this->orderService->addItem($order, $input->product, $input->quantity);
                $this->addFlash('success', 'Позиция добавлена. Цена и себестоимость сохранены на момент добавления.');
                return $this->redirectToRoute('app_order_show', ['id' => $id]);
            } catch (\DomainException | \InvalidArgumentException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }
        $this->addFlash('error', 'Не удалось добавить позицию. Проверьте поля формы.');
        return $this->redirectToRoute('app_order_show', ['id' => $id]);
    }

    #[Route('/orders/{id}/status', name: 'app_order_change_status', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function changeStatus(int $id, Request $request, SalesOrderRepository $repository): Response
    {
        $order = $repository->find($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::CHANGE_STATUS, $order);
        if (!$this->isCsrfTokenValid('order_status_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        $rawStatus = (string) $request->request->get('status');
        $targetStatus = OrderStatus::tryFrom($rawStatus);
        if ($targetStatus === null) {
            $this->addFlash('error', 'Недопустимый переход статуса заявки.');

            return $this->redirectToRoute('app_order_show', ['id' => $id]);
        }

        try {
            $this->orderService->changeStatus($order, $targetStatus);
            $this->addFlash('success', 'Статус заявки изменён.');
        } catch (\DomainException) {
            $this->addFlash('error', 'Недопустимый переход статуса заявки.');
        }

        return $this->redirectToRoute('app_order_show', ['id' => $id]);
    }

    #[Route('/orders/{id}/delete', name: 'app_order_delete', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function delete(int $id, Request $request, SalesOrderRepository $repository): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::DELETE, $order);
        if (!$this->isCsrfTokenValid('delete_order_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }

        $this->orderService->deleteOrder($order);
        $this->addFlash('success', 'Заявка удалена.');

        return $this->redirectToRoute('app_order_index');
    }
}
