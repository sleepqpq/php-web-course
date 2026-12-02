<?php

declare(strict_types=1);

namespace App\Model;

use App\Entity\Customer;
use App\Entity\Product;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateOrderInput
{
    #[Assert\NotNull(message: 'Выберите сотрудника-заявителя.')]
    public ?Customer $customer = null;

    #[Assert\NotNull(message: 'Выберите товар или услугу.')]
    public ?Product $product = null;

    #[Assert\Range(min: 1, max: 100, notInRangeMessage: 'Количество должно быть от {{ min }} до {{ max }}.')]
    public int $quantity = 1;
}
