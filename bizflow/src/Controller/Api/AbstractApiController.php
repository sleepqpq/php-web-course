<?php

declare(strict_types=1);

namespace App\Controller\Api;

use FOS\RestBundle\Controller\AbstractFOSRestController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class AbstractApiController extends AbstractFOSRestController
{
    public function __construct(
        protected readonly ValidatorInterface $validator,
        protected readonly SerializerInterface $serializer,
    ) {
    }

    /** @return array<string, mixed>|JsonResponse */
    protected function readJsonObject(Request $request): array|JsonResponse
    {
        $contentType = strtolower((string) $request->headers->get('Content-Type', ''));
        if (preg_match('/^application\/json(?:\s*;|$)/D', $contentType) !== 1) {
            return $this->apiError(Response::HTTP_UNSUPPORTED_MEDIA_TYPE, 'Требуется Content-Type: application/json.');
        }

        $content = trim($request->getContent());
        if ($content === '') {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Тело JSON-запроса не должно быть пустым.');
        }

        try {
            $decoded = json_decode($content, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Тело запроса содержит некорректный JSON.');
        }

        if (!$decoded instanceof \stdClass) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Корнем JSON должен быть объект.');
        }

        return get_object_vars($decoded);
    }

    /** @param list<string> $allowedFields */
    protected function rejectUnknownFields(array $payload, array $allowedFields): ?JsonResponse
    {
        $unknown = array_values(array_diff(array_keys($payload), $allowedFields));
        if ($unknown === []) {
            return null;
        }

        return $this->apiError(
            Response::HTTP_BAD_REQUEST,
            'Запрос содержит неизвестные поля.',
            array_map(static fn (string $field): array => [
                'field' => $field,
                'message' => 'Это поле не разрешено API.',
            ], $unknown),
        );
    }

    protected function hydrateDto(object $dto, array $payload): object
    {
        foreach ($payload as $field => $value) {
            if (property_exists($dto, (string) $field)) {
                $dto->{$field} = $value;
            }
        }

        return $dto;
    }

    protected function validationError(object $dto): ?JsonResponse
    {
        $violations = $this->validator->validate($dto);
        if (count($violations) === 0) {
            return null;
        }

        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = [
                'field' => $violation->getPropertyPath(),
                'message' => $violation->getMessage(),
            ];
        }

        return $this->apiError(Response::HTTP_UNPROCESSABLE_ENTITY, 'Переданные данные не прошли проверку.', $errors);
    }

    /**
     * @param list<string> $allowedSorts
     * @return array{page:int,limit:int,search:string,sort:string,direction:string}|JsonResponse
     */
    protected function parseListOptions(Request $request, array $allowedSorts, string $defaultSort): array|JsonResponse
    {
        $query = $request->query->all();
        $page = $this->positiveInteger($query['page'] ?? '1');
        $limit = $this->positiveInteger($query['limit'] ?? '20');
        if ($page === null || $page > 1_000_000) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр page должен быть целым числом от 1 до 1000000.');
        }
        if ($limit === null || $limit > 100) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр limit должен находиться в диапазоне от 1 до 100.');
        }

        $search = $query['search'] ?? '';
        if (!is_string($search)) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр search должен быть строкой.');
        }
        $search = trim($search);
        if ($this->unicodeLength($search) > 150) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр search не должен превышать 150 символов.');
        }

        $sortValue = $query['sort'] ?? $defaultSort;
        if (!is_string($sortValue) || $sortValue === '') {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Параметр sort должен быть строкой.');
        }
        $descending = str_starts_with($sortValue, '-');
        $direction = $descending ? 'DESC' : 'ASC';
        $sort = $descending ? substr($sortValue, 1) : $sortValue;
        if (!in_array($sort, $allowedSorts, true)) {
            return $this->apiError(Response::HTTP_BAD_REQUEST, 'Недопустимое значение параметра sort.');
        }

        return [
            'page' => $page,
            'limit' => $limit,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
        ];
    }

    protected function unicodeLength(string $value): int
    {
        $count = preg_match_all('/./us', $value);
        return $count === false ? PHP_INT_MAX : $count;
    }

    protected function positiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }
        if (!is_string($value) || !preg_match('/^[0-9]+$/D', $value)) {
            return null;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $parsed === false ? null : $parsed;
    }

    /** @param list<array{field:string,message:string}> $errors */
    protected function apiError(int $status, string $detail, array $errors = []): JsonResponse
    {
        $titles = [
            400 => 'Некорректный запрос',
            403 => 'Доступ запрещён',
            404 => 'Ресурс не найден',
            409 => 'Конфликт данных',
            413 => 'Файл слишком большой',
            415 => 'Неподдерживаемый тип содержимого',
            422 => 'Ошибка проверки данных',
        ];

        return new JsonResponse([
            'type' => 'about:blank',
            'title' => $titles[$status] ?? 'Ошибка запроса',
            'status' => $status,
            'detail' => $detail,
            'errors' => $errors,
        ], $status);
    }

    /** @param array<string, mixed> $data */
    protected function fosJsonResponse(array $data, int $status = Response::HTTP_OK, array $groups = []): Response
    {
        $context = $groups === [] ? [] : ['groups' => $groups];
        $normalized = $this->serializer->normalize($data, 'json', $context);
        $view = $this->view($normalized, $status);
        $view->setFormat('json');

        return $this->handleView($view);
    }

    protected function jsonResponse(mixed $data, int $status = Response::HTTP_OK, array $groups = []): JsonResponse
    {
        $context = $groups === [] ? [] : ['groups' => $groups];
        return $this->json($data, $status, [], $context);
    }

    protected function csrfErrorIfInvalid(Request $request, string $tokenId): ?JsonResponse
    {
        if ($this->isCsrfTokenValid($tokenId, (string) $request->headers->get('X-CSRF-Token', ''))) {
            return null;
        }

        return $this->apiError(Response::HTTP_FORBIDDEN, 'Недействительный или отсутствующий CSRF-токен.');
    }
}
