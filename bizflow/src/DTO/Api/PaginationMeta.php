<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PaginationMeta',
    type: 'object',
    required: ['page', 'limit', 'total'],
    properties: [
        new OA\Property(property: 'page', type: 'integer', minimum: 1, example: 1),
        new OA\Property(property: 'limit', type: 'integer', minimum: 1, maximum: 100, example: 20),
        new OA\Property(property: 'total', type: 'integer', minimum: 0, example: 42),
    ],
)]
final class PaginationMeta
{
}
