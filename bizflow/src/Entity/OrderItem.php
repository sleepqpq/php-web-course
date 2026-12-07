<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'sales_order_items')]
#[ORM\Index(name: 'idx_sales_order_items_order', columns: ['sales_order_id'])]
#[ORM\Index(name: 'idx_sales_order_items_product', columns: ['product_id'])]
class OrderItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SalesOrder::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'sales_order_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'FK_SALES_ORDER_ITEMS_ORDER')]
    private SalesOrder $salesOrder;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'orderItems')]
    #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'RESTRICT', foreignKeyName: 'FK_SALES_ORDER_ITEMS_PRODUCT')]
    private Product $product;

    #[Assert\Positive]
    #[ORM\Column(options: ['unsigned' => true])]
    private int $quantity;

    /** Цена и себестоимость фиксируются на момент добавления позиции. */
    #[Assert\PositiveOrZero]
    #[ORM\Column(name: 'unit_price_cents', options: ['unsigned' => true])]
    private int $unitPriceCents;

    /** Не включать в serializer groups: себестоимость является внутренним полем. */
    #[Assert\PositiveOrZero]
    #[ORM\Column(name: 'unit_cost_cents', options: ['unsigned' => true, 'default' => 0])]
    private int $unitCostCents;

    public function __construct(Product $product, int $quantity, int $unitPriceCents, int $unitCostCents = 0)
    {
        if ($quantity < 1 || $unitPriceCents < 0 || $unitCostCents < 0) {
            throw new \InvalidArgumentException('Количество должно быть положительным, цена и себестоимость — неотрицательными.');
        }
        $this->product = $product;
        $product->addOrderItem($this);
        $this->quantity = $quantity;
        $this->unitPriceCents = $unitPriceCents;
        $this->unitCostCents = $unitCostCents;
    }

    #[Groups(['order:read'])]
    public function getId(): ?int { return $this->id; }
    public function getSalesOrder(): SalesOrder { return $this->salesOrder; }
    public function setSalesOrder(SalesOrder $order): self
    {
        if (isset($this->salesOrder) && $this->salesOrder !== $order) {
            $this->salesOrder->removeItem($this);
        }
        $this->salesOrder = $order;
        if (!$order->getItems()->contains($this)) { $order->addItem($this); }
        return $this;
    }
    #[Groups(['order:read'])]
    public function getProduct(): Product { return $this->product; }
    public function setProduct(Product $product): self
    {
        if ($this->product !== $product) {
            $this->product->removeOrderItem($this);
            $this->product = $product;
            $product->addOrderItem($this);
        }
        return $this;
    }
    #[Groups(['order:read'])]
    public function getQuantity(): int { return $this->quantity; }
    #[Groups(['order:read'])]
    public function getUnitPriceCents(): int { return $this->unitPriceCents; }
    public function getUnitCostCents(): int { return $this->unitCostCents; }
    #[Groups(['order:read'])]
    public function getLineTotalCents(): int { return $this->quantity * $this->unitPriceCents; }
    public function getLineCostCents(): int { return $this->quantity * $this->unitCostCents; }
}
