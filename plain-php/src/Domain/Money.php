<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

final readonly class Money
{
    private function __construct(public int $kopecks)
    {
        if ($kopecks < 0) {
            throw new InvalidArgumentException('Сумма не может быть отрицательной.');
        }
    }

    public static function fromKopecks(int $kopecks): self
    {
        return new self($kopecks);
    }

    /**
     * Разбирает сумму в рублях без использования float.
     * Допускаются целые рубли или 1–2 знака после точки/запятой.
     */
    public static function fromDecimal(string $amount): self
    {
        $amount = trim(str_replace(',', '.', $amount));

        if (!preg_match('/^(0|[1-9]\d*)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new InvalidArgumentException('Цена должна быть положительным числом с максимум двумя знаками после точки.');
        }

        $rubles = (int) $matches[1];
        $fraction = str_pad($matches[2] ?? '', 2, '0');
        $kopecks = ($rubles * 100) + (int) $fraction;

        return new self($kopecks);
    }

    public function format(): string
    {
        return number_format(intdiv($this->kopecks, 100), 0, ',', ' ')
            . ',' . str_pad((string) ($this->kopecks % 100), 2, '0', STR_PAD_LEFT) . ' ₽';
    }
}
