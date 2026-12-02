<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class UserSessionSerializationTest extends TestCase
{
    public function testPasswordHashIsNotWrittenIntoSerializedSessionUser(): void
    {
        $passwordHash = '$2y$13$example-hash-used-only-by-this-unit-test';
        $user = (new User())
            ->setEmail('session@example.test')
            ->setFullName('Session User')
            ->setRoles(['ROLE_USER'])
            ->setPassword($passwordHash);

        $serialized = serialize($user);

        self::assertStringNotContainsString($passwordHash, $serialized);
        self::assertStringContainsString('passwordFingerprint', $serialized);
        /** @var User $restored */
        $restored = unserialize($serialized, ['allowed_classes' => [User::class]]);
        self::assertStringNotContainsString($passwordHash, serialize($restored));
    }

    public function testSessionUserRemainsEqualToFreshEntityWhenPasswordIsUnchanged(): void
    {
        $user = (new User())->setEmail('same@example.test')->setFullName('Same User')->setRoles(['ROLE_SALES'])->setPassword('encoded-password-hash');
        /** @var User $restored */
        $restored = unserialize(serialize($user), ['allowed_classes' => [User::class]]);
        $fresh = (new User())->setEmail('same@example.test')->setFullName('Same User')->setRoles(['ROLE_SALES'])->setPassword('encoded-password-hash');

        self::assertTrue($restored->isEqualTo($fresh));
    }

    public function testPasswordChangeInvalidatesSerializedSessionUser(): void
    {
        $user = (new User())->setEmail('changed@example.test')->setFullName('Changed User')->setPassword('old-encoded-password');
        /** @var User $restored */
        $restored = unserialize(serialize($user), ['allowed_classes' => [User::class]]);
        $fresh = (new User())->setEmail('changed@example.test')->setFullName('Changed User')->setPassword('new-encoded-password');

        self::assertFalse($restored->isEqualTo($fresh));
    }
}
