<?php

declare(strict_types=1);

namespace App\Model;

use Symfony\Component\Validator\Constraints as Assert;

final class DiscountSimulatorInput
{
    #[Assert\Range(min: 1, max: 1000000)]
    public int $plannedVolume = 100;

    #[Assert\NotBlank]
    #[Assert\Regex('/^(?:0|[1-9][0-9]*)(?:[.,][0-9]{1,2})?$/D')]
    public string $unitPrice = '100.00';

    #[Assert\NotBlank]
    #[Assert\Regex('/^(?:0|[1-9][0-9]*)(?:[.,][0-9]{1,2})?$/D')]
    public string $unitCost = '60.00';

    #[Assert\NotBlank]
    #[Assert\Regex('/^(?:100(?:[.,]0{1,2})?|(?:[0-9]{1,2})(?:[.,][0-9]{1,2})?)$/D')]
    public string $discountPercent = '10';
}
