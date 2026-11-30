<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Создаёт отдельные Doctrine-таблицы, не затрагивая SQL-таблицы ЛР-02. */
final class Version20261129120000 extends AbstractMigration
{
    public function getDescription(): string { return 'Создание ORM-схемы BizFlow: сотрудники, товары, заявки и позиции'; }
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE app_customers (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, phone VARCHAR(32) DEFAULT NULL, company VARCHAR(255) DEFAULT NULL, comment LONGTEXT DEFAULT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, vip TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_app_customers_email (email), INDEX idx_app_customers_active (active), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE app_products (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, sku VARCHAR(64) NOT NULL, cost_cents INT UNSIGNED NOT NULL, price_cents INT UNSIGNED NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_app_products_sku (sku), INDEX idx_app_products_active (active), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE sales_orders (id INT AUTO_INCREMENT NOT NULL, customer_id INT NOT NULL, order_number VARCHAR(32) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_sales_orders_number (order_number), INDEX idx_sales_orders_customer (customer_id), INDEX idx_sales_orders_status (status), INDEX idx_sales_orders_created_at (created_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE sales_order_items (id INT AUTO_INCREMENT NOT NULL, sales_order_id INT NOT NULL, product_id INT NOT NULL, quantity INT UNSIGNED NOT NULL, unit_price_cents INT UNSIGNED NOT NULL, INDEX idx_sales_order_items_order (sales_order_id), INDEX idx_sales_order_items_product (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql('ALTER TABLE sales_orders ADD CONSTRAINT FK_SALES_ORDERS_CUSTOMER FOREIGN KEY (customer_id) REFERENCES app_customers (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE sales_order_items ADD CONSTRAINT FK_SALES_ORDER_ITEMS_ORDER FOREIGN KEY (sales_order_id) REFERENCES sales_orders (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE sales_order_items ADD CONSTRAINT FK_SALES_ORDER_ITEMS_PRODUCT FOREIGN KEY (product_id) REFERENCES app_products (id) ON DELETE RESTRICT');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sales_order_items DROP FOREIGN KEY FK_SALES_ORDER_ITEMS_ORDER');
        $this->addSql('ALTER TABLE sales_order_items DROP FOREIGN KEY FK_SALES_ORDER_ITEMS_PRODUCT');
        $this->addSql('ALTER TABLE sales_orders DROP FOREIGN KEY FK_SALES_ORDERS_CUSTOMER');
        $this->addSql('DROP TABLE sales_order_items');
        $this->addSql('DROP TABLE sales_orders');
        $this->addSql('DROP TABLE app_products');
        $this->addSql('DROP TABLE app_customers');
    }
}
