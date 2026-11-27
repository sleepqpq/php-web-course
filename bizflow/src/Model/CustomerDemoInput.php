<?php

declare(strict_types=1);

namespace App\Model;

/** Данные демонстрационной формы. Они не сохраняются в базу данных. */
final class CustomerDemoInput
{
    public ?string $name = null;

    public ?string $email = null;
}
