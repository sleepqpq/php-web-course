<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\OrderItem;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Form\OrderCreateType;
use App\Model\CreateOrderInput;
use App\Repository\SalesOrderRepository;
use App\Security\SalesOrderVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    private const STATUSES = [
        'new' => 'Новая', 'confirmed' => 'Подтверждена', 'paid' => 'Оплачена',
        'shipped' => 'Передана в работу', 'completed' => 'Завершена', 'cancelled' => 'Отменена',
    ];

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
        return $this->render('order/index.html.twig', ['pagination' => $pagination, 'selected_status' => $status, 'statuses' => self::STATUSES]);
    }

    #[Route('/orders/new', name: 'app_order_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $input = new CreateOrderInput();
        $form = $this->createForm(OrderCreateType::class, $input);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $input->customer !== null && $input->product !== null) {
            $user = $this->getUser();
            if (!$user instanceof User) { throw $this->createAccessDeniedException(); }
            $number = 'WEB-' . (new \DateTimeImmutable())->format('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $order = new SalesOrder($input->customer, $number, 'new', $user);
            $item = new OrderItem($input->product, $input->quantity, $input->product->getPriceCents());
            $order->addItem($item);
            $entityManager->persist($item);
            $entityManager->persist($order);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Заявка %s создана.', $order->getOrderNumber()));
            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }
        return $this->render('order/new.html.twig', ['form' => $form->createView()], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/orders/{id}', name: 'app_order_show', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    public function show(int $id, SalesOrderRepository $repository): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) { throw $this->createNotFoundException('Заявка не найдена.'); }
        $this->denyAccessUnlessGranted(SalesOrderVoter::VIEW, $order);
        return $this->render('order/show.html.twig', ['order' => $order, 'statuses' => self::STATUSES]);
    }

    #[Route('/orders/{id}/edit', name: 'app_order_edit', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, SalesOrderRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) { throw $this->createNotFoundException('Заявка не найдена.'); }
        $this->denyAccessUnlessGranted(SalesOrderVoter::EDIT, $order);
        if ($order->getStatus() !== 'new' || $order->getItems()->count() !== 1) { throw $this->createAccessDeniedException('Редактировать можно только новую заявку с одной позицией.'); }
        $oldItem = $order->getItems()->first();
        $input = new CreateOrderInput();
        $input->customer = $order->getCustomer();
        $input->product = $oldItem->getProduct();
        $input->quantity = $oldItem->getQuantity();
        $form = $this->createForm(OrderCreateType::class, $input);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $input->customer !== null && $input->product !== null) {
            $order->removeItem($oldItem);
            $oldItem->getProduct()->removeOrderItem($oldItem);
            $entityManager->remove($oldItem);
            $order->setCustomer($input->customer);
            $newItem = new OrderItem($input->product, $input->quantity, $input->product->getPriceCents());
            $order->addItem($newItem);
            $entityManager->persist($newItem);
            $entityManager->flush();
            $this->addFlash('success', 'Заявка обновлена; цена зафиксирована на момент сохранения.');
            return $this->redirectToRoute('app_order_show', ['id' => $id]);
        }
        return $this->render('order/edit.html.twig', ['order' => $order, 'form' => $form->createView()], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/orders/{id}/status', name: 'app_order_change_status', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function changeStatus(int $id, Request $request, SalesOrderRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $order = $repository->find($id);
        if (!$order instanceof SalesOrder) { throw $this->createNotFoundException('Заявка не найдена.'); }
        $this->denyAccessUnlessGranted(SalesOrderVoter::CHANGE_STATUS, $order);
        if (!$this->isCsrfTokenValid('order_status_' . $id, (string) $request->request->get('_token'))) { throw $this->createAccessDeniedException('Неверный CSRF-токен.'); }
        $next = (string) $request->request->get('status');
        $transitions = ['new' => ['confirmed', 'cancelled'], 'confirmed' => ['paid', 'cancelled'], 'paid' => ['shipped'], 'shipped' => ['completed'], 'completed' => [], 'cancelled' => []];
        if (!isset(self::STATUSES[$next]) || !in_array($next, $transitions[$order->getStatus()] ?? [], true)) {
            $this->addFlash('error', 'Недопустимый переход статуса заявки.');
        } else {
            $order->setStatus($next);
            $entityManager->flush();
            $this->addFlash('success', 'Статус заявки изменён.');
        }
        return $this->redirectToRoute('app_order_show', ['id' => $id]);
    }

    #[Route('/orders/{id}/delete', name: 'app_order_delete', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function delete(int $id, Request $request, SalesOrderRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $order = $repository->findWithItems($id);
        if (!$order instanceof SalesOrder) { throw $this->createNotFoundException('Заявка не найдена.'); }
        $this->denyAccessUnlessGranted(SalesOrderVoter::DELETE, $order);
        if (!$this->isCsrfTokenValid('delete_order_' . $id, (string) $request->request->get('_token'))) { throw $this->createAccessDeniedException('Неверный CSRF-токен.'); }
        foreach ($order->getItems() as $item) { $item->getProduct()->removeOrderItem($item); $order->removeItem($item); $entityManager->remove($item); }
        $entityManager->remove($order);
        $entityManager->flush();
        $this->addFlash('success', 'Заявка удалена.');
        return $this->redirectToRoute('app_order_index');
    }
}
