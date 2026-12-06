<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(
    schema: 'CreateOrderRequest',
    required: ['customerId', 'productId', 'quantity'],
    properties: [
        new OA\Property(property: 'customerId', type: 'integer', minimum: 1, example: 1),
        new OA\Property(property: 'productId', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'quantity', type: 'integer', minimum: 1, example: 1),
    ],
    type: 'object'
)]
final class CreateOrderRequest
{
    #[Assert\NotNull]
    #[Assert\Type(type: 'integer')]
    #[Assert\Positive]
    public mixed $customerId = null;

    #[Assert\NotNull]
    #[Assert\Type(type: 'integer')]
    #[Assert\Positive]
    public mixed $productId = null;

    #[Assert\NotNull]
    #[Assert\Type(type: 'integer')]
    #[Assert\Positive]
    public mixed $quantity = null;
}
