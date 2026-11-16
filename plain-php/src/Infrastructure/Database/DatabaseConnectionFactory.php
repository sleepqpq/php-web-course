<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Config\DatabaseConfig;
use PDO;
use RuntimeException;

final class DatabaseConnectionFactory
{
    public static function connect(DatabaseConfig $config, ?string $driver = null): PDO|\mysqli
    {
        $selectedDriver = $driver ?? $config->driver;

        if ($selectedDriver === 'pdo') {
            if (!extension_loaded('pdo_mysql')) {
                throw new RuntimeException('Расширение pdo_mysql не установлено. Включите его для PHP.');
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config->host,
                $config->port,
                $config->database
            );

            return new PDO($dsn, $config->username, $config->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        if ($selectedDriver === 'mysqli') {
            if (!extension_loaded('mysqli')) {
                throw new RuntimeException('Расширение mysqli не установлено. Включите его для PHP.');
            }

            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $connection = new \mysqli(
                $config->host,
                $config->username,
                $config->password,
                $config->database,
                $config->port
            );
            $connection->set_charset('utf8mb4');

            return $connection;
        }

        throw new RuntimeException('Неизвестный драйвер базы данных.');
    }
}
