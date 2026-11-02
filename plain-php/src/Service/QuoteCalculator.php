<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Money;
use App\Domain\Quote;
use InvalidArgumentException;

final class QuoteCalculator
{
    public function calculate(int $quantity, Money $unitPrice, int $discountPercent): Quote
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Количество должно быть больше нуля.');
        }

        if ($unitPrice->kopecks <= 0) {
            throw new InvalidArgumentException('Цена должна быть больше нуля.');
        }

        if ($discountPercent < 0 || $discountPercent > 50) {
            throw new InvalidArgumentException('Скидка должна быть в диапазоне от 0 до 50%.');
        }

        $subtotalKopecks = $quantity * $unitPrice->kopecks;

        // Округление до целой копейки по правилу half-up.
        $discountKopecks = intdiv(($subtotalKopecks * $discountPercent) + 50, 100);

        return new Quote(
            $quantity,
            $unitPrice,
            $discountPercent,
            Money::fromKopecks($subtotalKopecks),
            Money::fromKopecks($discountKopecks),
            Money::fromKopecks($subtotalKopecks - $discountKopecks)
        );
    }
}
