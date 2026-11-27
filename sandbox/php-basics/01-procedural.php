<?php

declare(strict_types=1);

$appName = 'BizFlow';
$maxCustomers = 100;
$isDebug = true;

$customers = [
    [
        'id' => 1,
        'name' => 'Иван Петров',
        'email' => 'ivan.petrov@company.test',
    ],
    [
        'id' => 2,
        'name' => 'Анна Смирнова',
        'email' => 'anna.smirnova@company.test',
    ],
    [
        'id' => 3,
        'name' => 'Сергей Кузнецов',
        'email' => 'sergey.kuznetsov@company.test',
    ],
];

echo $appName . PHP_EOL;
echo 'Максимум сотрудников: ' . $maxCustomers . PHP_EOL;
echo 'Режим отладки: ' . ($isDebug ? 'включён' : 'выключен') . PHP_EOL;

foreach ($customers as $customer) {
    if ($customer['id'] > 0) {
        echo $customer['id'] . ': ' . $customer['name'] . PHP_EOL;
    }
}

/**
 * Возвращает сотрудника с указанным идентификатором или null, если запись
 * отсутствует в переданном массиве.
 *
 * @param list<array{id:int, name:string, email:string}> $customers
 * @return array{id:int, name:string, email:string}|null
 */
function findCustomerById(array $customers, int $id): ?array
{
    foreach ($customers as $customer) {
        if ($customer['id'] === $id) {
            return $customer;
        }
    }

    return null;
}

$customer = findCustomerById($customers, 2);

if ($customer === null) {
    echo 'Сотрудник не найден' . PHP_EOL;
} else {
    echo 'Найден сотрудник: ' . $customer['name'] . PHP_EOL;
}
