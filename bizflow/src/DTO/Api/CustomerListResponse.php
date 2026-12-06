<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CustomerListResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\Entity\Customer::class, groups: ['customer:read']))),
        new OA\Property(property: 'meta', ref: new \Nelmio\ApiDocBundle\Attribute\Model(type: \App\DTO\Api\PaginationMeta::class)),
    ],
)]
final class CustomerListResponse
{
}
