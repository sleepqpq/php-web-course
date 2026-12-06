<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Product;
use App\Repository\ProductRepository;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/products')]
#[OA\Tag(name: 'Products')]
final class ProductsApiController extends AbstractApiController
{
    #[Route('', name: 'api_products_index', methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Get(
        path: '/api/products',
        summary: 'Получить товары и услуги с пагинацией',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'inactive'])),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'sku', '-sku', 'priceCents', '-priceCents', 'createdAt', '-createdAt'])),
        ],
        responses: [new OA\Response(response: 200, description: 'Список товаров', content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\ProductListResponse::class))), new OA\Response(response: 400, description: 'Некорректные параметры', content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\ApiError::class))), new OA\Response(response: 403, description: 'Доступ запрещён')],
        security: [['SessionAuth' => []]],
    )]
    public function index(Request $request, ProductRepository $products): Response
    {
        $options = $this->parseListOptions($request, ['name', 'sku', 'priceCents', 'createdAt'], 'name');
        if ($options instanceof JsonResponse) {
            return $options;
        }

        $status = $request->query->all()['status'] ?? null;
        if ($status !== null && !in_array($status, ['active', 'inactive'], true)) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр status должен быть active или inactive.');
        }
        $active = $status === null ? null : $status === 'active';

        $result = $products->findApiPage(
            $options['search'], $active, $options['sort'], $options['direction'], $options['page'], $options['limit'],
        );

        return $this->fosJsonResponse([
            'data' => $result['items'],
            'meta' => ['page' => $options['page'], 'limit' => $options['limit'], 'total' => $result['total']],
        ], Response::HTTP_OK, ['product:read']);
    }

    #[Route('/{id}', name: 'api_products_show', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Get(
        path: '/api/products/{id}',
        summary: 'Получить товар по идентификатору',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [new OA\Response(response: 200, description: 'Карточка товара', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'data', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\Product::class, groups: ['product:read']))])), new OA\Response(response: 404, description: 'Товар не найден'), new OA\Response(response: 403, description: 'Доступ запрещён')],
        security: [['SessionAuth' => []]],
    )]
    public function show(int $id, ProductRepository $products): Response
    {
        $product = $products->find($id);
        if (!$product instanceof Product) {
            throw $this->createNotFoundException('Товар не найден.');
        }

        return $this->jsonResponse(['data' => $product], Response::HTTP_OK, ['product:read']);
    }
}
