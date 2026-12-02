<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UserRegistrationTest extends WebTestCase
{
    public function testRegistrationCreatesStandardUserWithHashedPassword(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Зарегистрироваться')->form();
        $email = 'registered-' . bin2hex(random_bytes(5)) . '@example.test';
        $form['user_registration[fullName]'] = 'Новый пользователь';
        $form['user_registration[email]'] = $email;
        $form['user_registration[plainPassword][first]'] = 'SecureTestPass123!';
        $form['user_registration[plainPassword][second]'] = 'SecureTestPass123!';
        $client->submit($form);
        self::assertResponseRedirects('/login');
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        self::assertContains('ROLE_USER', $user->getRoles());
        self::assertNotSame('SecureTestPass123!', $user->getPassword());
    }

    public function testRegistrationRequiresMatchingPasswords(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Зарегистрироваться')->form();
        $form['user_registration[fullName]'] = 'Новый пользователь';
        $form['user_registration[email]'] = 'mismatch-' . bin2hex(random_bytes(4)) . '@example.test';
        $form['user_registration[plainPassword][first]'] = 'SecureTestPass123!';
        $form['user_registration[plainPassword][second]'] = 'DifferentPass123!';
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Пароли должны совпадать.');
    }
}
