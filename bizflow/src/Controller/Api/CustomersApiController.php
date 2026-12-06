<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\DTO\Api\CreateCustomerRequest;
use App\DTO\Api\PatchCustomerRequest;
use App\Entity\Customer;
use App\Repository\CustomerRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/customers')]
#[OA\Tag(name: 'Customers')]
final class CustomersApiController extends AbstractApiController
{
    #[Route('', name: 'api_customers_index', methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Get(
        path: '/api/customers',
        summary: 'Получить сотрудников с пагинацией и фильтрами',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1), example: 1),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100), example: 20),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string'), example: 'Анна'),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'inactive'])),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'email', '-email', 'createdAt', '-createdAt'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Список сотрудников и метаданные пагинации', content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\CustomerListResponse::class))),
            new OA\Response(response: 400, description: 'Некорректные query-параметры', content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\ApiError::class))),
            new OA\Response(response: 403, description: 'Требуется роль ROLE_SALES'),
        ],
        security: [['SessionAuth' => []]],
    )]
    public function index(Request $request, CustomerRepository $customers): Response
    {
        $options = $this->parseListOptions($request, ['name', 'email', 'createdAt'], 'name');
        if ($options instanceof JsonResponse) {
            return $options;
        }

        $status = $request->query->all()['status'] ?? null;
        if ($status !== null && !in_array($status, ['active', 'inactive'], true)) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр status должен быть active или inactive.');
        }
        $active = $status === null ? null : $status === 'active';

        $result = $customers->findApiPage(
            $options['search'], $active, $options['sort'], $options['direction'], $options['page'], $options['limit'],
        );

        return $this->fosJsonResponse([
            'data' => $result['items'],
            'meta' => ['page' => $options['page'], 'limit' => $options['limit'], 'total' => $result['total']],
        ], Response::HTTP_OK, ['customer:read']);
    }

    #[Route('/{id}', name: 'api_customers_show', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Get(
        path: '/api/customers/{id}',
        summary: 'Получить сотрудника по идентификатору',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [new OA\Response(response: 200, description: 'Карточка сотрудника', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'data', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\Customer::class, groups: ['customer:read']))])), new OA\Response(response: 404, description: 'Сотрудник не найден'), new OA\Response(response: 403, description: 'Доступ запрещён')],
        security: [['SessionAuth' => []]],
    )]
    public function show(int $id, CustomerRepository $customers): Response
    {
        $customer = $customers->find($id);
        if (!$customer instanceof Customer) {
            throw $this->createNotFoundException('Сотрудник не найден.');
        }

        return $this->jsonResponse(['data' => $customer], Response::HTTP_OK, ['customer:read']);
    }

    #[Route('', name: 'api_customers_create', methods: ['POST'])]
    #[IsGranted('ROLE_SALES')]
    #[OA\Post(
        path: '/api/customers',
        summary: 'Создать сотрудника',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\CreateCustomerRequest::class))),
        responses: [new OA\Response(response: 201, description: 'Сотрудник создан', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'data', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\Customer::class, groups: ['customer:read']))])), new OA\Response(response: 403, description: 'Недействительный CSRF-токен или нет роли'), new OA\Response(response: 409, description: 'Email уже используется'), new OA\Response(response: 422, description: 'Ошибка валидации')],
        security: [['SessionAuth' => []]],
    )]
    public function create(Request $request, CustomerRepository $customers, EntityManagerInterface $entityManager): Response
    {
        $csrfError = $this->csrfErrorIfInvalid($request, 'ajax_customer_create');
        if ($csrfError !== null) {
            return $csrfError;
        }

        $payload = $this->readJsonObject($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }
        $unknownFields = $this->rejectUnknownFields($payload, ['name', 'email', 'phone', 'company']);
        if ($unknownFields !== null) {
            return $unknownFields;
        }

        $dto = $this->hydrateDto(new CreateCustomerRequest(), $payload);
        $validationError = $this->validationError($dto);
        if ($validationError !== null) {
            return $validationError;
        }

        $email = strtolower(trim((string) $dto->email));
        if ($customers->findOneBy(['email' => $email]) instanceof Customer) {
            return $this->apiError(Response::HTTP_CONFLICT, 'Сотрудник с таким email уже существует.');
        }

        $customer = (new Customer())
            ->setName((string) $dto->name)
            ->setEmail($email)
            ->setPhone($dto->phone === null ? null : (string) $dto->phone)
            ->setCompany($dto->company === null ? null : (string) $dto->company);

        try {
            $entityManager->persist($customer);
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->apiError(Response::HTTP_CONFLICT, 'Сотрудник с таким email уже существует.');
        }

        $response = $this->jsonResponse(['data' => $customer], Response::HTTP_CREATED, ['customer:read']);
        $response->headers->set('Location', $this->generateUrl('api_customers_show', ['id' => $customer->getId()]));

        return $response;
    }

    #[Route('/{id}', name: 'api_customers_patch', requirements: ['id' => '[1-9][0-9]*'], methods: ['PATCH'])]
    #[IsGranted('ROLE_MANAGER')]
    #[OA\Patch(
        path: '/api/customers/{id}',
        summary: 'Частично изменить сотрудника',
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\PatchCustomerRequest::class))),
        responses: [new OA\Response(response: 204, description: 'Изменения применены'), new OA\Response(response: 403, description: 'Доступ запрещён'), new OA\Response(response: 404, description: 'Сотрудник не найден'), new OA\Response(response: 409, description: 'Email уже используется'), new OA\Response(response: 422, description: 'Ошибка валидации')],
        security: [['SessionAuth' => []]],
    )]
    public function patch(int $id, Request $request, CustomerRepository $customers, EntityManagerInterface $entityManager): Response
    {
        $customer = $customers->find($id);
        if (!$customer instanceof Customer) {
            throw $this->createNotFoundException('Сотрудник не найден.');
        }

        $csrfError = $this->csrfErrorIfInvalid($request, 'api_customer_patch_' . $id);
        if ($csrfError !== null) {
            return $csrfError;
        }
        $payload = $this->readJsonObject($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }
        $unknownFields = $this->rejectUnknownFields($payload, ['name', 'email', 'phone', 'company']);
        if ($unknownFields !== null) {
            return $unknownFields;
        }

        $dto = new PatchCustomerRequest();
        $dto->providedFields = array_keys($payload);
        $this->hydrateDto($dto, $payload);
        $validationError = $this->validationError($dto);
        if ($validationError !== null) {
            return $validationError;
        }

        if (in_array('email', $dto->providedFields, true)) {
            $email = strtolower(trim((string) $dto->email));
            $existing = $customers->findOneBy(['email' => $email]);
            if ($existing instanceof Customer && $existing->getId() !== $customer->getId()) {
                return $this->apiError(Response::HTTP_CONFLICT, 'Сотрудник с таким email уже существует.');
            }
            $customer->setEmail($email);
        }
        if (in_array('name', $dto->providedFields, true)) {
            $customer->setName((string) $dto->name);
        }
        if (in_array('phone', $dto->providedFields, true)) {
            $customer->setPhone($dto->phone === null ? null : (string) $dto->phone);
        }
        if (in_array('company', $dto->providedFields, true)) {
            $customer->setCompany($dto->company === null ? null : (string) $dto->company);
        }

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->apiError(Response::HTTP_CONFLICT, 'Сотрудник с таким email уже существует.');
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
