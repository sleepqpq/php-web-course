<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiError',
    required: ['type', 'title', 'status', 'detail', 'errors'],
    properties: [
        new OA\Property(property: 'type', type: 'string', example: 'about:blank'),
        new OA\Property(property: 'title', type: 'string', example: 'Ошибка проверки данных'),
        new OA\Property(property: 'status', type: 'integer', example: 422),
        new OA\Property(property: 'detail', type: 'string', example: 'Переданные данные не прошли проверку.'),
        new OA\Property(property: 'errors', type: 'array', items: new OA\Items(type: 'object', properties: [new OA\Property(property: 'field', type: 'string'), new OA\Property(property: 'message', type: 'string')])),
    ],
    type: 'object'
)]
final class ApiError
{
}
