<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AuthenticatedWebTestCase extends WebTestCase
{
    protected function createAuthenticatedClient(string $role): KernelBrowser
    {
        $emails = [
            'ROLE_USER' => 'user@bizflow.local',
            'ROLE_SALES' => 'sales@bizflow.local',
            'ROLE_MANAGER' => 'manager@bizflow.local',
            'ROLE_ADMIN' => 'admin@bizflow.local',
        ];
        $email = $emails[$role] ?? throw new \InvalidArgumentException('Неизвестная тестовая роль: ' . $role);
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            self::fail('Тестовый пользователь не найден. Сначала выполните APP_ENV=test php bin/console app:demo:seed.');
        }
        $client->loginUser($user);
        return $client;
    }
}
