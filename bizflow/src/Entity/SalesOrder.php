<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SalesOrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[\OpenApi\Attributes\Schema(schema: 'SalesOrder', type: 'object', properties: [new \OpenApi\Attributes\Property(property: 'id', type: 'integer'), new \OpenApi\Attributes\Property(property: 'orderNumber', type: 'string'), new \OpenApi\Attributes\Property(property: 'status', type: 'string'), new \OpenApi\Attributes\Property(property: 'customer', ref: '#/components/schemas/Customer'), new \OpenApi\Attributes\Property(property: 'items', type: 'array', items: new \OpenApi\Attributes\Items(type: 'object')), new \OpenApi\Attributes\Property(property: 'totalCents', type: 'integer')])]
#[ORM\Entity(repositoryClass: SalesOrderRepository::class)]
#[ORM\Table(name: 'sales_orders')]
#[ORM\UniqueConstraint(name: 'uniq_sales_orders_number', columns: ['order_number'])]
#[ORM\Index(name: 'idx_sales_orders_customer', columns: ['customer_id'])]
#[ORM\Index(name: 'idx_sales_orders_status', columns: ['status'])]
#[ORM\Index(name: 'idx_sales_orders_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'idx_sales_orders_created_by', columns: ['created_by_id'])]
class SalesOrder
{
    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'salesOrder', targetEntity: OrderItem::class)]
    private Collection $items;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'order_number', length: 32)]
    private string $orderNumber;

    #[ORM\ManyToOne(targetEntity: Customer::class, inversedBy: 'salesOrders')]
    #[ORM\JoinColumn(name: 'customer_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'FK_SALES_ORDERS_CUSTOMER')]
    private Customer $customer;

    #[ORM\Column(length: 20)]
    private string $status = 'new';

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', nullable: true, onDelete: 'SET NULL', foreignKeyName: 'FK_SALES_ORDERS_CREATED_BY')]
    private ?User $createdBy = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(Customer $customer, string $orderNumber, string $status = 'new', ?User $createdBy = null)
    {
        $this->items = new ArrayCollection();
        $this->customer = $customer;
        $customer->addSalesOrder($this);
        $this->orderNumber = $orderNumber;
        $this->setStatus($status);
        $this->createdBy = $createdBy;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    #[Groups(['order:read'])]
    public function getId(): ?int { return $this->id; }
    #[Groups(['order:read'])]
    public function getOrderNumber(): string { return $this->orderNumber; }
    #[Groups(['order:read'])]
    public function getCustomer(): Customer { return $this->customer; }
    public function setCustomer(Customer $customer): self { if ($this->customer !== $customer) { $this->customer->removeSalesOrder($this); $this->customer = $customer; $customer->addSalesOrder($this); } return $this; }
    #[Groups(['order:read'])]
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self
    {
        if (!in_array($status, ['new', 'confirmed', 'paid', 'shipped', 'completed', 'cancelled'], true)) { throw new \InvalidArgumentException('Неизвестный статус заявки.'); }
        $this->status = $status; $this->updatedAt = new \DateTimeImmutable(); return $this;
    }
    public function getCreatedBy(): ?User { return $this->createdBy; }
    #[Groups(['order:read'])]
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }
    #[Groups(['order:read'])]
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $value): self { $this->updatedAt = $value; return $this; }
    /** @return Collection<int, OrderItem> */
    #[Groups(['order:read'])]
    public function getItems(): Collection { return $this->items; }
    public function addItem(OrderItem $item): self { if (!$this->items->contains($item)) { $this->items->add($item); $item->setSalesOrder($this); } return $this; }
    public function removeItem(OrderItem $item): self { $this->items->removeElement($item); return $this; }
    public function totalBeforeDiscountCents(): int { $total = 0; foreach ($this->items as $item) { $total += $item->getLineTotalCents(); } return $total; }
    #[Groups(['order:read'])]
    public function getTotalCents(): int { return $this->totalBeforeDiscountCents(); }
}
