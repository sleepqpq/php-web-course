<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Adds a historical unit-cost snapshot to each order line. */
final class Version20261203120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавление исторической себестоимости в позиции заказов для расчёта валовой прибыли';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sales_order_items ADD unit_cost_cents INT UNSIGNED DEFAULT 0 NOT NULL');
        $this->addSql('UPDATE sales_order_items item INNER JOIN app_products product ON product.id = item.product_id SET item.unit_cost_cents = product.cost_cents');
    }

    public function down(Schema $schema): void
    {
        // ВНИМАНИЕ: откат удаляет сохранённые снимки себестоимости. Перед down() нужен backup.
        $this->addSql('ALTER TABLE sales_order_items DROP unit_cost_cents');
    }
}
