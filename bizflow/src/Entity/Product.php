<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[\OpenApi\Attributes\Schema(schema: 'Product', type: 'object', properties: [new \OpenApi\Attributes\Property(property: 'id', type: 'integer'), new \OpenApi\Attributes\Property(property: 'name', type: 'string'), new \OpenApi\Attributes\Property(property: 'sku', type: 'string'), new \OpenApi\Attributes\Property(property: 'priceCents', type: 'integer'), new \OpenApi\Attributes\Property(property: 'active', type: 'boolean')])]
#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'app_products')]
#[ORM\UniqueConstraint(name: 'uniq_app_products_sku', columns: ['sku'])]
#[ORM\Index(name: 'idx_app_products_active', columns: ['active'])]
#[UniqueEntity(fields: ['sku'], message: 'Товар с таким артикулом уже существует.')]
class Product
{
    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'product', targetEntity: OrderItem::class)]
    private Collection $orderItems;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: 'Укажите название товара.')]
    #[Assert\Length(max: 255)]
    #[ORM\Column(length: 255)]
    private string $name = '';

    #[Assert\NotBlank(message: 'Укажите артикул.')]
    #[Assert\Length(max: 64)]
    #[ORM\Column(length: 64)]
    private string $sku = '';

    #[Assert\PositiveOrZero]
    #[ORM\Column(name: 'cost_cents', options: ['unsigned' => true])]
    private int $costCents = 0;

    #[Assert\Positive]
    #[ORM\Column(name: 'price_cents', options: ['unsigned' => true])]
    private int $priceCents = 1;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct() { $this->orderItems = new ArrayCollection(); $this->createdAt = new \DateTimeImmutable(); }
    #[Groups(['product:read', 'order:read'])]
    public function getId(): ?int { return $this->id; }
    #[Groups(['product:read', 'order:read'])]
    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = trim($name); return $this; }
    #[Groups(['product:read', 'order:read'])]
    public function getSku(): string { return $this->sku; }
    public function setSku(string $sku): self { $this->sku = strtoupper(trim($sku)); return $this; }
    public function getCostCents(): int { return $this->costCents; }
    public function setCostCents(int $value): self { if ($value < 0) { throw new \InvalidArgumentException('Себестоимость не может быть отрицательной.'); } $this->costCents = $value; return $this; }
    #[Groups(['product:read'])]
    public function getPriceCents(): int { return $this->priceCents; }
    public function setPriceCents(int $value): self { if ($value < 1) { throw new \InvalidArgumentException('Цена должна быть больше нуля.'); } $this->priceCents = $value; return $this; }
    #[Groups(['product:read'])]
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }
    #[Groups(['product:read'])]
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }
    /** @return Collection<int, OrderItem> */ public function getOrderItems(): Collection { return $this->orderItems; }
    public function addOrderItem(OrderItem $item): self { if (!$this->orderItems->contains($item)) { $this->orderItems->add($item); } return $this; }
    public function removeOrderItem(OrderItem $item): self { $this->orderItems->removeElement($item); return $this; }
}
