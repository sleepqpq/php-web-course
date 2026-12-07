<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\Support\AuthenticatedWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityAccessTest extends AuthenticatedWebTestCase
{
    public function testGuestIsRedirectedToLoginWhenOpeningDashboard(): void
    {
        $client = static::createClient();
        $client->request('GET', '/dashboard');
        self::assertResponseRedirects('/login');
    }

    public function testUserCanOpenOwnProfileButCannotOpenManagementDashboard(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_USER');
        $client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Обычный пользователь');
        $client->request('GET', '/dashboard');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/management/discount-simulator');
        self::assertResponseStatusCodeSame(403);
    }

    public function testUserCannotOpenAdminPage(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_USER');
        $client->request('GET', '/admin/users');
        self::assertResponseStatusCodeSame(403);
    }

    public function testSalesUserCanCreateOrderForm(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('GET', '/orders/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="create_order[customer]"]');
        self::assertSelectorExists('select[name="create_order[product]"]');
    }

    public function testSalesUserCannotDeleteUser(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('POST', '/admin/users/1/delete', ['_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testManagerCanEditProduct(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/products/1/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Редактирование товара');
    }

    public function testAdminCanOpenUserManagement(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_ADMIN');
        $client->request('GET', '/admin/users');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Пользователи системы');
        self::assertSelectorTextContains('body', 'manager@bizflow.local');
    }

    public function testManagerHasInheritedSalesAndUserRoles(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/customers');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
    }

    public function testLoginAuthenticatesARegisteredUser(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $plainPassword = 'LoginTestPass123!';
        $email = 'login-' . bin2hex(random_bytes(5)) . '@example.test';
        $user = (new User())->setEmail($email)->setFullName('Пользователь для проверки входа')->setRoles(['ROLE_USER']);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, $plainPassword));
        $container->get(EntityManagerInterface::class)->persist($user);
        $container->get(EntityManagerInterface::class)->flush();

        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Войти')->form();
        $form['email'] = $email;
        $form['password'] = $plainPassword;
        $client->submit($form);

        self::assertResponseRedirects('/profile');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('h1');
    }

    public function testAdminDeleteRequiresValidCsrfToken(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_ADMIN');
        $client->request('POST', '/admin/users/1/delete', ['_token' => 'invalid-token']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testLogoutRouteIsHandledBySecurityFirewall(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_USER');
        $crawler = $client->request('GET', '/profile');
        self::assertResponseIsSuccessful();

        $logoutForm = null;
        foreach ($crawler->filter('form') as $formEl) {
            $action = $formEl->getAttribute('action');
            if (str_contains($action, 'logout') || str_contains($formEl->textContent, 'Выйти')) {
                $logoutForm = (new \Symfony\Component\DomCrawler\Crawler($formEl, $client->getInternalRequest()->getUri()))->form();
                break;
            }
        }
        self::assertNotNull($logoutForm, 'Форма выхода не найдена на /profile');

        $client->submit($logoutForm);
        self::assertResponseRedirects('/');
        $client->followRedirect();
        $client->request('GET', '/dashboard');
        self::assertResponseRedirects('/login');
    }
}
