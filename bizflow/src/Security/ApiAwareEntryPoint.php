<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Для /api возвращает JSON 401 вместо редиректа на форму входа;
 * обычные страницы сайта по-прежнему обрабатывает form_login.
 */
final class ApiAwareEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(
        #[Autowire(service: 'security.authenticator.form_login.main')]
        private readonly AuthenticationEntryPointInterface $webEntryPoint,
    ) {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        $path = $request->getPathInfo();
        if (str_starts_with($path, '/api/') && !str_starts_with($path, '/api/doc')) {
            return new JsonResponse([
                'type' => 'about:blank',
                'title' => 'Требуется аутентификация',
                'status' => Response::HTTP_UNAUTHORIZED,
                'detail' => 'Для доступа к API необходимо войти в систему.',
                'errors' => [],
            ], Response::HTTP_UNAUTHORIZED, ['WWW-Authenticate' => 'Session']);
        }

        return $this->webEntryPoint->start($request, $authException);
    }
}
