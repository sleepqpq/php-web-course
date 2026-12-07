<?php

declare(strict_types=1);

namespace App\Model;

use App\Entity\Product;
use Symfony\Component\Validator\Constraints as Assert;

final class AddOrderItemInput
{
    #[Assert\NotNull(message: 'Выберите товар.')]
    public ?Product $product = null;

    #[Assert\Range(min: 1, max: 1000)]
    public int $quantity = 1;
}
