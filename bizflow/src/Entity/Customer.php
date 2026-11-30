<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CustomerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CustomerRepository::class)]
#[ORM\Table(name: 'app_customers')]
#[ORM\UniqueConstraint(name: 'uniq_app_customers_email', columns: ['email'])]
#[ORM\Index(name: 'idx_app_customers_active', columns: ['active'])]
#[UniqueEntity(fields: ['email'], message: 'Сотрудник с таким email уже существует.')]
class Customer
{
    /** @var Collection<int, SalesOrder> */
    #[ORM\OneToMany(mappedBy: 'customer', targetEntity: SalesOrder::class)]
    private Collection $salesOrders;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: 'Укажите имя сотрудника.')]
    #[Assert\Length(max: 255, maxMessage: 'Имя не должно превышать {{ limit }} символов.')]
    #[ORM\Column(length: 255)]
    private string $name = '';

    #[Assert\NotBlank(message: 'Укажите электронную почту.')]
    #[Assert\Email(message: 'Введите корректный адрес электронной почты.')]
    #[Assert\Length(max: 255)]
    #[ORM\Column(length: 255)]
    private string $email = '';

    #[Assert\Length(max: 32, maxMessage: 'Телефон не должен превышать {{ limit }} символа.')]
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $phone = null;

    #[Assert\Length(max: 255, maxMessage: 'Название компании не должно превышать {{ limit }} символов.')]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $company = null;

    #[Assert\Length(max: 1000, maxMessage: 'Комментарий не должен превышать {{ limit }} символов.')]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(options: ['default' => false])]
    private bool $vip = false;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->salesOrders = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = trim($name); return $this; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = strtolower(trim($email)); return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): self { $this->phone = $phone !== null ? trim($phone) : null; return $this; }
    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $company): self { $this->company = $company !== null ? trim($company) : null; return $this; }
    public function getComment(): ?string { return $this->comment; }
    public function setComment(?string $comment): self { $this->comment = $comment !== null ? trim($comment) : null; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    public function isVip(): bool { return $this->vip; }
    public function setVip(bool $vip): self { $this->vip = $vip; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    /** @return Collection<int, SalesOrder> */
    public function getSalesOrders(): Collection { return $this->salesOrders; }
    public function addSalesOrder(SalesOrder $order): self { if (!$this->salesOrders->contains($order)) { $this->salesOrders->add($order); } return $this; }
    public function removeSalesOrder(SalesOrder $order): self { $this->salesOrders->removeElement($order); return $this; }
}
