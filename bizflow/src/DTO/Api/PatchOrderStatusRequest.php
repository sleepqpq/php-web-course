<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(
    schema: 'PatchOrderStatusRequest',
    required: ['status'],
    properties: [new OA\Property(property: 'status', type: 'string', enum: ['new', 'confirmed', 'paid', 'shipped', 'completed', 'cancelled'])],
    type: 'object'
)]
final class PatchOrderStatusRequest
{
    #[Assert\NotBlank]
    #[Assert\Type(type: 'string')]
    #[Assert\Choice(choices: ['new', 'confirmed', 'paid', 'shipped', 'completed', 'cancelled'], message: 'Неизвестный статус заявки.')]
    public mixed $status = null;
}
