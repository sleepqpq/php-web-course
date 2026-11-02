<?php

declare(strict_types=1);

use App\Controller\QuoteController;
use App\Http\Request;
use App\Http\Response;
use App\Service\QuoteCalculator;

require dirname(__DIR__) . '/vendor/autoload.php';

$request = Request::fromGlobals();
$calculator = new QuoteCalculator();
$quoteController = new QuoteController($calculator);

try {
    $response = match ($request->path) {
        '/' => Response::html(
            '<h1>Техническая поддержка компании</h1>'
            . '<p>Учебный каркас корпоративной системы обработки заявок сотрудников.</p>'
            . '<p><a href="/about">О проекте</a> · <a href="/health">Состояние сервиса</a></p>'
        ),
        '/health' => Response::json([
            'status' => 'ok',
            'php' => PHP_VERSION,
            'timestamp' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
        ]),
        '/about' => Response::html(
            '<h1>О проекте</h1>'
            . '<p>Система предназначена для регистрации, учёта и обработки обращений сотрудников в техническую поддержку.</p>'
            . '<p>В лабораторной № 1 демонстрируются HTTP-маршрутизация, Composer, ООП и изолируемая бизнес-логика.</p>'
        ),
        '/quote' => $quoteController->calculate($request),
        default => Response::html('<h1>404 — Страница не найдена</h1>', 404),
    };
} catch (InvalidArgumentException $exception) {
    $response = Response::html(
        '<h1>400 — Некорректный запрос</h1><p>'
        . htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</p>',
        400
    );
} catch (Throwable $exception) {
    error_log((string) $exception);
    $response = Response::html('<h1>500 — Внутренняя ошибка сервера</h1>', 500);
}

$response->send();
