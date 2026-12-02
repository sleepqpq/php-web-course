<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_users', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_app_users_email', columns: ['email'])], indexes: [new ORM\Index(name: 'idx_app_users_active', columns: ['active'])])]
#[UniqueEntity(fields: ['email'], message: 'Пользователь с таким email уже зарегистрирован.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 255)]
    private ?string $password = '';

    /** Fingerprint используется только в сериализованном объекте Security token. */
    private ?string $sessionPasswordFingerprint = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    #[ORM\Column(name: 'full_name', length: 180)]
    private string $fullName = '';

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = strtolower(trim($email)); return $this; }
    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): ?string { return $this->password; }
    public function setPassword(string $password): self { $this->password = $password; $this->sessionPasswordFingerprint = null; return $this; }

    /**
     * Symfony сериализует User в сессию. Вместо password hash сохраняется только
     * короткий контрольный отпечаток, который позволяет инвалидировать сессию
     * после смены пароля, не помещая сам хеш в session storage.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'passwordFingerprint' => $this->sessionPasswordFingerprint ?? hash('sha256', (string) $this->password),
            'roles' => $this->roles,
            'fullName' => $this->fullName,
            'active' => $this->active,
            'createdAt' => $this->createdAt,
        ];
    }

    /** @param array<string, mixed> $data */
    public function __unserialize(array $data): void
    {
        $this->id = $data['id'];
        $this->email = $data['email'];
        $this->password = null;
        $this->sessionPasswordFingerprint = $data['passwordFingerprint'];
        $this->roles = $data['roles'];
        $this->fullName = $data['fullName'];
        $this->active = $data['active'];
        $this->createdAt = $data['createdAt'] instanceof \DateTimeImmutable ? $data['createdAt'] : new \DateTimeImmutable();
    }

    public function isEqualTo(UserInterface $user): bool
    {
        if (!$user instanceof self) {
            return false;
        }

        $storedFingerprint = $this->sessionPasswordFingerprint ?? hash('sha256', (string) $this->password);

        return $this->getUserIdentifier() === $user->getUserIdentifier()
            && hash_equals($storedFingerprint, hash('sha256', (string) $user->getPassword()))
            && $this->getRoles() === $user->getRoles()
            && $this->active === $user->active;
    }
    /** @return list<string> */
    public function getRoles(): array { $roles = $this->roles; $roles[] = 'ROLE_USER'; return array_values(array_unique($roles)); }
    /** @param list<string> $roles */
    public function setRoles(array $roles): self { $this->roles = array_values(array_unique($roles)); return $this; }
    public function getFullName(): string { return $this->fullName; }
    public function setFullName(string $fullName): self { $this->fullName = trim($fullName); return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function eraseCredentials(): void
    {
        // В сущности не хранится открытый пароль; временный пароль находится только в форме.
    }
}
