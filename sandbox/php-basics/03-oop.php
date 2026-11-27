<?php

declare(strict_types=1);

final class Customer
{
    private static int $createdCount = 0;

    public function __construct(
        private int $id,
        private string $name,
        private string $email,
    ) {
        self::$createdCount++;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public static function getCreatedCount(): int
    {
        return self::$createdCount;
    }
}

interface CustomerFormatterInterface
{
    public function format(Customer $customer): string;
}

final class CustomerFormatter implements CustomerFormatterInterface
{
    public function format(Customer $customer): string
    {
        return sprintf(
            '%d: %s <%s>',
            $customer->getId(),
            $customer->getName(),
            $customer->getEmail(),
        );
    }
}

$customer = new Customer(
    1,
    'Иван Петров',
    'ivan.petrov@company.test',
);

$formatter = new CustomerFormatter();

echo $customer->getName() . PHP_EOL;
echo $customer->getEmail() . PHP_EOL;
echo $formatter->format($customer) . PHP_EOL;
echo 'Создано объектов Customer: ' . Customer::getCreatedCount() . PHP_EOL;

// В Symfony классы распределены по файлам и пространствам имён, например:
// namespace App\Controller;
// use Symfony\Component\HttpFoundation\Response;
// Маршруты контроллеров объявляются PHP Attributes: #[Route('/health')].
