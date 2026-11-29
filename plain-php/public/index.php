<?php

declare(strict_types=1);

use App\Config\DatabaseConfig;
use App\Config\Env;
use App\Controller\CustomerController;
use App\Controller\OrderController;
use App\Controller\QuoteController;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Database\DatabaseConnectionFactory;
use App\Infrastructure\Database\RepositoryFactory;
use App\Service\OrderService;
use App\Service\QuoteCalculator;

require dirname(__DIR__) . '/vendor/autoload.php';
Env::load(dirname(__DIR__) . '/.env');

$request = Request::fromGlobals();
$calculator = new QuoteCalculator();
$quoteController = new QuoteController($calculator);
$isApiRequest = str_starts_with($request->path, '/customers')
    || str_starts_with($request->path, '/orders')
    || str_starts_with($request->path, '/reports/');

try {
    if ($request->method === 'GET' && $request->path === '/') {
        $response = Response::html(
            '<h1>Техническая поддержка компании</h1>'
            . '<p>Учебный каркас корпоративной системы обработки заявок сотрудников.</p>'
            . '<ul><li><a href="/about">О проекте</a></li>'
            . '<li><a href="/health">Состояние сервиса</a></li>'
            . '<li><a href="/customers">Список сотрудников (JSON)</a></li>'
            . '<li><a href="/quote">Расчёт стоимости</a></li></ul>'
        );
    } elseif ($request->method === 'GET' && $request->path === '/health') {
        $response = Response::json([
            'status' => 'ok',
            'php' => PHP_VERSION,
            'timestamp' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
        ]);
    } elseif ($request->method === 'GET' && $request->path === '/about') {
        $response = Response::html(
            '<h1>О проекте</h1>'
            . '<p>Система предназначена для регистрации, учёта и обработки обращений сотрудников в техническую поддержку.</p>'
            . '<p>Лабораторная № 2 добавляет MySQL, слой репозиториев, PDO, MySQLi и транзакции.</p>'
        );
    } elseif ($request->method === 'GET' && $request->path === '/quote') {
        $response = $quoteController->calculate($request);
    } else {
        $customerIdRoute = preg_match('#^/customers/(\d+)$#', $request->path, $customerMatches) === 1;
        $customerOrdersRoute = preg_match('#^/customers/(\d+)/orders$#', $request->path, $customerOrdersMatches) === 1;
        $customerStatsRoute = preg_match('#^/customers/(\d+)/stats$#', $request->path, $customerStatsMatches) === 1;
        $databaseRoute = ($request->method === 'GET' && in_array($request->path, [
            '/customers', '/customers/search', '/reports/customers-without-orders', '/reports/top-customers'
        ], true))
            || ($request->method === 'POST' && in_array($request->path, ['/customers', '/orders'], true))
            || ($request->method === 'GET' && ($customerIdRoute || $customerOrdersRoute || $customerStatsRoute));

        if (!$databaseRoute) {
            $response = $isApiRequest
                ? Response::json(['error' => 'Маршрут не найден.'], 404)
                : Response::html('<h1>404 — Страница не найдена</h1>', 404);
        } else {
            $databaseConfig = DatabaseConfig::fromEnvironment();
            $connection = DatabaseConnectionFactory::connect($databaseConfig);
            $customerRepository = RepositoryFactory::customers($connection);
            $orderRepository = RepositoryFactory::orders($connection);
            $customerController = new CustomerController($customerRepository);
            $orderController = new OrderController(new OrderService($orderRepository));

            if ($request->method === 'GET' && $request->path === '/customers') {
                $response = $customerController->index();
            } elseif ($request->method === 'GET' && $request->path === '/customers/search') {
                $response = $customerController->searchByEmail($request->queryString('email') ?? '');
            } elseif ($request->method === 'POST' && $request->path === '/customers') {
                $response = $customerController->create($request->jsonBody());
            } elseif ($request->method === 'GET' && $customerIdRoute) {
                $response = $customerController->show((int) $customerMatches[1]);
            } elseif ($request->method === 'GET' && $customerOrdersRoute) {
                $response = $customerController->orders((int) $customerOrdersMatches[1]);
            } elseif ($request->method === 'GET' && $customerStatsRoute) {
                $response = $customerController->stats((int) $customerStatsMatches[1]);
            } elseif ($request->method === 'GET' && $request->path === '/reports/customers-without-orders') {
                $response = $customerController->withoutOrders();
            } elseif ($request->method === 'GET' && $request->path === '/reports/top-customers') {
                $response = $customerController->topCustomers();
            } elseif ($request->method === 'POST' && $request->path === '/orders') {
                $response = $orderController->create($request->jsonBody());
            } else {
                $response = Response::json(['error' => 'Маршрут не найден.'], 404);
            }
        }
    }
} catch (InvalidArgumentException $exception) {
    $response = $isApiRequest
        ? Response::json(['error' => $exception->getMessage()], 400)
        : Response::html(
            '<h1>400 — Некорректный запрос</h1><p>'
            . htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p>',
            400
        );
} catch (Throwable $exception) {
    // Подробности остаются в журнале сервера и не показываются клиенту.
    error_log($exception::class . ': ' . $exception->getMessage());
    $response = $isApiRequest
        ? Response::json(['error' => 'Внутренняя ошибка сервера. Проверьте настройки БД и журнал сервера.'], 500)
        : Response::html('<h1>500 — Внутренняя ошибка сервера</h1>', 500);
}

$response->send();
