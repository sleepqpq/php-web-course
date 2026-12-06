<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(
    schema: 'CreateCustomerRequest',
    required: ['name', 'email'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Анна Смирнова'),
        new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'anna@example.test'),
        new OA\Property(property: 'phone', type: 'string', nullable: true, maxLength: 32, example: '+7 900 000-00-00'),
        new OA\Property(property: 'company', type: 'string', nullable: true, maxLength: 255, example: 'ООО Пример'),
    ],
    type: 'object'
)]
final class CreateCustomerRequest
{
    #[Assert\NotBlank(message: 'Укажите имя сотрудника.', normalizer: "trim")]
    #[Assert\Type(type: 'string', message: 'Имя должно быть строкой.')]
    #[Assert\Length(max: 255)]
    public mixed $name = null;

    #[Assert\NotBlank(message: 'Укажите email сотрудника.', normalizer: "trim")]
    #[Assert\Type(type: 'string', message: 'Email должен быть строкой.')]
    #[Assert\Email(message: 'Введите корректный email.')]
    #[Assert\Length(max: 255)]
    public mixed $email = null;

    #[Assert\Type(type: 'string', message: 'Телефон должен быть строкой.')]
    #[Assert\Length(max: 32)]
    public mixed $phone = null;

    #[Assert\Type(type: 'string', message: 'Название компании должно быть строкой.')]
    #[Assert\Length(max: 255)]
    public mixed $company = null;
}
