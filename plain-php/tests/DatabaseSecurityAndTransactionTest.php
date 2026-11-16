<?php

declare(strict_types=1);

namespace Tests;

use App\Config\DatabaseConfig;
use App\Infrastructure\Database\DatabaseConnectionFactory;
use App\Repository\MysqliCustomerRepository;
use App\Repository\MysqliOrderRepository;
use App\Repository\PdoCustomerRepository;
use App\Repository\PdoOrderRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use Throwable;

final class DatabaseSecurityAndTransactionTest extends TestCase
{
    private DatabaseConfig $config;

    protected function setUp(): void
    {
        $this->config = DatabaseConfig::fromEnvironment();
    }

    public function testPdoTreatsSqlInjectionPayloadAsAnEmailValue(): void
    {
        $connection = $this->connectOrSkip('pdo');
        $repository = new PdoCustomerRepository($connection);

        self::assertNull($repository->findByEmail("' OR 1=1 --"));
        self::assertNotNull($repository->findByEmail('ivan.petrov@company.test'));
    }

    public function testMysqliTreatsSqlInjectionPayloadAsAnEmailValue(): void
    {
        $connection = $this->connectOrSkip('mysqli');
        $repository = new MysqliCustomerRepository($connection);

        self::assertNull($repository->findByEmail("' OR 1=1 --"));
        self::assertNotNull($repository->findByEmail('ivan.petrov@company.test'));
    }

    public function testPdoRollsBackOrderWhenAnItemInsertFails(): void
    {
        $connection = $this->connectOrSkip('pdo');
        $repository = new PdoOrderRepository($connection);
        $before = (int) $connection->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $failed = false;

        try {
            $repository->createWithItems(1, 'new', 100, [[
                'title' => 'Тестовая позиция',
                'quantity' => 1,
                'price_cents' => -1,
            ]]);
        } catch (Throwable) {
            $failed = true;
        }

        $after = (int) $connection->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        self::assertTrue($failed, 'Ожидалась ошибка при вставке некорректной позиции.');
        self::assertSame($before, $after, 'Заказ не должен сохраниться после rollback.');
    }

    public function testMysqliRollsBackOrderWhenAnItemInsertFails(): void
    {
        $connection = $this->connectOrSkip('mysqli');
        $repository = new MysqliOrderRepository($connection);
        $result = $connection->query('SELECT COUNT(*) AS total FROM orders');
        $before = (int) $result->fetch_assoc()['total'];
        $failed = false;

        try {
            $repository->createWithItems(1, 'new', 100, [[
                'title' => 'Тестовая позиция',
                'quantity' => 1,
                'price_cents' => -1,
            ]]);
        } catch (Throwable) {
            $failed = true;
        }

        $result = $connection->query('SELECT COUNT(*) AS total FROM orders');
        $after = (int) $result->fetch_assoc()['total'];
        self::assertTrue($failed, 'Ожидалась ошибка при вставке некорректной позиции.');
        self::assertSame($before, $after, 'Заказ не должен сохраниться после rollback.');
    }

    private function connectOrSkip(string $driver): PDO|\mysqli
    {
        $extension = $driver === 'pdo' ? 'pdo_mysql' : 'mysqli';
        if (!extension_loaded($extension)) {
            self::markTestSkipped("Для этого теста необходимо расширение PHP {$extension}.");
        }

        try {
            return DatabaseConnectionFactory::connect($this->config, $driver);
        } catch (Throwable $exception) {
            self::markTestSkipped('MySQL недоступен для интеграционного теста: ' . $exception->getMessage());
            throw new \RuntimeException('Интеграционный тест пропущен.');
        }
    }
}
