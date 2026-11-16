<?php

declare(strict_types=1);

namespace App\Http;

use InvalidArgumentException;
use JsonException;

final readonly class Request
{
    /** @param array<string, mixed> $query */
    public function __construct(
        public string $method,
        public string $path,
        public array $query,
        public string $body = ''
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $body = file_get_contents('php://input');

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            is_string($path) && $path !== '' ? $path : '/',
            $_GET,
            $body === false ? '' : $body
        );
    }

    public function queryString(string $key): ?string
    {
        $value = $this->query[$key] ?? null;

        if (is_string($value) || is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function jsonBody(): array
    {
        try {
            $data = json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Тело запроса должно содержать корректный JSON.');
        }

        if (!is_array($data)) {
            throw new InvalidArgumentException('JSON должен содержать объект с параметрами.');
        }

        return $data;
    }
}
