<?php

declare(strict_types=1);

namespace App\Service;

final class OrderNumberGenerator
{
    public function __construct(
        private readonly string $prefix = 'ORD',
    ) {
    }

    public function generate(): string
    {
        $stamp = (new \DateTimeImmutable())->format('ymdHis');
        $suffix = strtoupper(bin2hex(random_bytes(2)));

        return sprintf('%s-%s-%s', $this->prefix, $stamp, $suffix);
    }
}
