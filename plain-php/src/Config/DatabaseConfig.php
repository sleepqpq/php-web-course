<?php

declare(strict_types=1);

namespace App\Config;

final readonly class DatabaseConfig
{
    public function __construct(
        public string $driver,
        public string $host,
        public int $port,
        public string $database,
        public string $username,
        public string $password
    ) {
    }

    public static function fromEnvironment(): self
    {
        $driver = strtolower(Env::get('DB_DRIVER', 'pdo'));
        if (!in_array($driver, ['pdo', 'mysqli'], true)) {
            throw new \InvalidArgumentException('DB_DRIVER должен быть pdo или mysqli.');
        }

        return new self(
            $driver,
            Env::get('DB_HOST', '127.0.0.1'),
            (int) Env::get('DB_PORT', '3306'),
            Env::get('DB_NAME', 'bizflow'),
            Env::get('DB_USER', 'bizflow'),
            Env::get('DB_PASSWORD', '')
        );
    }
}
