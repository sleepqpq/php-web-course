<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/** Приводит необработанные ошибки /api к единой JSON-структуре без stack trace. */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onKernelException', -10]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if (!str_starts_with($path, '/api/') || str_starts_with($path, '/api/doc')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = match (true) {
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            $exception instanceof AccessDeniedException => Response::HTTP_FORBIDDEN,
            $exception instanceof AuthenticationException => Response::HTTP_UNAUTHORIZED,
            default => Response::HTTP_INTERNAL_SERVER_ERROR,
        };

        $detail = $status >= 500
            ? 'Внутренняя ошибка сервера.'
            : ($exception->getMessage() !== '' ? $exception->getMessage() : 'Запрос не может быть выполнен.');
        $titles = [
            400 => 'Некорректный запрос',
            401 => 'Требуется аутентификация',
            403 => 'Доступ запрещён',
            404 => 'Ресурс не найден',
            405 => 'Метод не поддерживается',
            409 => 'Конфликт данных',
            415 => 'Неподдерживаемый тип содержимого',
            422 => 'Ошибка проверки данных',
        ];

        $event->setResponse(new JsonResponse([
            'type' => 'about:blank',
            'title' => $titles[$status] ?? 'Ошибка API',
            'status' => $status,
            'detail' => $detail,
            'errors' => [],
        ], $status));
    }
}
