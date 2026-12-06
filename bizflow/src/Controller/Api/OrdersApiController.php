<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\Api\CreateOrderRequest;
use App\DTO\Api\PatchOrderStatusRequest;
use App\Entity\Customer;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;
use App\Security\SalesOrderVoter;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/orders')]
#[OA\Tag(name: 'Orders')]
final class OrdersApiController extends AbstractApiController
{
    #[Route('', name: 'api_orders_index', methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Get(
        path: '/api/orders',
        summary: 'Получить заявки с пагинацией и фильтрами',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['new', 'confirmed', 'paid', 'shipped', 'completed', 'cancelled'])),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['createdAt', '-createdAt', 'orderNumber', '-orderNumber', 'status', '-status'])),
        ],
        responses: [new OA\Response(response: 200, description: 'Список заявок', content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\OrderListResponse::class))), new OA\Response(response: 400, description: 'Некорректные параметры', content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\ApiError::class))), new OA\Response(response: 403, description: 'Доступ запрещён')],
        security: [['SessionAuth' => []]],
    )]
    public function index(Request $request, SalesOrderRepository $orders): Response
    {
        $options = $this->parseListOptions($request, ['createdAt', 'orderNumber', 'status'], 'createdAt');
        if ($options instanceof JsonResponse) {
            return $options;
        }

        $status = $request->query->all()['status'] ?? null;
        if ($status !== null && (!is_string($status) || OrderStatus::tryFrom($status) === null)) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр status содержит неизвестное значение.');
        }

        $result = $orders->findApiPage(
            $options['search'], $status, $options['sort'], $options['direction'], $options['page'], $options['limit'],
        );

        return $this->fosJsonResponse([
            'data' => $result['items'],
            'meta' => ['page' => $options['page'], 'limit' => $options['limit'], 'total' => $result['total']],
        ], Response::HTTP_OK, ['order:read']);
    }

    #[Route('/{id}', name: 'api_orders_show', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Get(
        path: '/api/orders/{id}',
        summary: 'Получить заявку по идентификатору',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [new OA\Response(response: 200, description: 'Карточка заявки', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'data', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\SalesOrder::class, groups: ['order:read']))])) , new OA\Response(response: 404, description: 'Заявка не найдена'), new OA\Response(response: 403, description: 'Доступ запрещён')],
        security: [['SessionAuth' => []]],
    )]
    public function show(int $id, SalesOrderRepository $orders): Response
    {
        $order = $orders->findWithItems($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::VIEW, $order);

        return $this->jsonResponse(['data' => $order], Response::HTTP_OK, ['order:read']);
    }

    #[Route('', name: 'api_orders_create', methods: ['POST'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Post(
        path: '/api/orders',
        summary: 'Создать заявку на товар или услугу',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\CreateOrderRequest::class))),
        responses: [new OA\Response(response: 201, description: 'Заявка создана; ответ содержит id ресурса', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'data', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\SalesOrder::class, groups: ['order:read']))])) , new OA\Response(response: 403, description: 'Доступ запрещён или CSRF-токен недействителен'), new OA\Response(response: 404, description: 'Сотрудник или товар не найден'), new OA\Response(response: 422, description: 'Ошибка валидации')],
        security: [['SessionAuth' => []]],
    )]
    public function create(
        Request $request,
        CustomerRepository $customers,
        ProductRepository $products,
        OrderService $orderService,
    ): Response {
        $csrfError = $this->csrfErrorIfInvalid($request, 'api_order_create');
        if ($csrfError !== null) {
            return $csrfError;
        }
        $payload = $this->readJsonObject($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }
        $unknownFields = $this->rejectUnknownFields($payload, ['customerId', 'productId', 'quantity']);
        if ($unknownFields !== null) {
            return $unknownFields;
        }

        $dto = $this->hydrateDto(new CreateOrderRequest(), $payload);
        $validationError = $this->validationError($dto);
        if ($validationError !== null) {
            return $validationError;
        }

        $customer = $customers->find((int) $dto->customerId);
        if (!$customer instanceof Customer) {
            throw $this->createNotFoundException('Сотрудник для заявки не найден.');
        }
        $product = $products->find((int) $dto->productId);
        if (!$product instanceof Product || !$product->isActive()) {
            throw $this->createNotFoundException('Активный товар или услуга не найдены.');
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Требуется аутентификация.');
        }

        $order = $orderService->createOrder($customer, $product, (int) $dto->quantity, $user);
        $response = $this->jsonResponse(['data' => $order, 'id' => $order->getId()], Response::HTTP_CREATED, ['order:read']);
        $response->headers->set('Location', $this->generateUrl('api_orders_show', ['id' => $order->getId()]));

        return $response;
    }

    #[Route('/{id}/status', name: 'api_orders_patch_status', requirements: ['id' => '[1-9][0-9]*'], methods: ['PATCH'])]
    #[IsGranted('ROLE_MANAGER')]
    #[OA\Patch(
        path: '/api/orders/{id}/status',
        summary: 'Изменить статус заявки с проверкой допустимого перехода',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\PatchOrderStatusRequest::class))),
        responses: [new OA\Response(response: 200, description: 'Статус изменён', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'data', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\SalesOrder::class, groups: ['order:read']))])) , new OA\Response(response: 403, description: 'Недостаточно прав или неверный CSRF-токен'), new OA\Response(response: 404, description: 'Заявка не найдена'), new OA\Response(response: 409, description: 'Недопустимый переход статуса'), new OA\Response(response: 422, description: 'Неизвестный статус')],
        security: [['SessionAuth' => []]],
    )]
    public function patchStatus(int $id, Request $request, SalesOrderRepository $orders, OrderService $orderService): Response
    {
        $order = $orders->findWithItems($id);
        if (!$order instanceof SalesOrder) {
            throw $this->createNotFoundException('Заявка не найдена.');
        }
        $this->denyAccessUnlessGranted(SalesOrderVoter::CHANGE_STATUS, $order);

        $csrfError = $this->csrfErrorIfInvalid($request, 'api_order_status_' . $id);
        if ($csrfError !== null) {
            return $csrfError;
        }
        $payload = $this->readJsonObject($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }
        $unknownFields = $this->rejectUnknownFields($payload, ['status']);
        if ($unknownFields !== null) {
            return $unknownFields;
        }

        $dto = $this->hydrateDto(new PatchOrderStatusRequest(), $payload);
        $validationError = $this->validationError($dto);
        if ($validationError !== null) {
            return $validationError;
        }

        try {
            $orderService->changeStatus($order, OrderStatus::from((string) $dto->status));
        } catch (\DomainException $exception) {
            return $this->apiError(Response::HTTP_CONFLICT, $exception->getMessage());
        }

        return $this->jsonResponse(['data' => $order], Response::HTTP_OK, ['order:read']);
    }
}
