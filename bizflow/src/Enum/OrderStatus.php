<?php

declare(strict_types=1);

namespace App\Enum;

enum OrderStatus: string
{
    case NEW = 'new';
    case CONFIRMED = 'confirmed';
    case PAID = 'paid';
    case SHIPPED = 'shipped';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return false;
        }

        return match ($this) {
            self::NEW => in_array($target, [self::CONFIRMED, self::CANCELLED], true),
            self::CONFIRMED => in_array($target, [self::PAID, self::CANCELLED], true),
            self::PAID => $target === self::SHIPPED,
            self::SHIPPED => $target === self::COMPLETED,
            self::COMPLETED, self::CANCELLED => false,
        };
    }

    public function assertTransitionTo(self $target): void
    {
        if (!$this->canTransitionTo($target)) {
            throw new \DomainException(sprintf(
                'Недопустимый переход статуса заказа из "%s" в "%s".',
                $this->value,
                $target->value,
            ));
        }
    }
}
