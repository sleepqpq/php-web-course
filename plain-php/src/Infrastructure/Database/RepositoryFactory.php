<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Repository\CustomerRepositoryInterface;
use App\Repository\MysqliCustomerRepository;
use App\Repository\MysqliOrderRepository;
use App\Repository\OrderRepositoryInterface;
use App\Repository\PdoCustomerRepository;
use App\Repository\PdoOrderRepository;
use PDO;
use RuntimeException;

final class RepositoryFactory
{
    public static function customers(PDO|\mysqli $connection): CustomerRepositoryInterface
    {
        if ($connection instanceof PDO) {
            return new PdoCustomerRepository($connection);
        }
        if ($connection instanceof \mysqli) {
            return new MysqliCustomerRepository($connection);
        }
        throw new RuntimeException('Неподдерживаемое подключение к БД.');
    }

    public static function orders(PDO|\mysqli $connection): OrderRepositoryInterface
    {
        if ($connection instanceof PDO) {
            return new PdoOrderRepository($connection);
        }
        if ($connection instanceof \mysqli) {
            return new MysqliOrderRepository($connection);
        }
        throw new RuntimeException('Неподдерживаемое подключение к БД.');
    }
}
