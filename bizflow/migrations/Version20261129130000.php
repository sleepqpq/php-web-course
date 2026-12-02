<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Добавляет пользователей и связь автора заявки, не пересоздавая ORM-таблицы ЛР-05. */
final class Version20261129130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавление пользователей BizFlow и связи автора заявки';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE app_users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, full_name VARCHAR(180) NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_app_users_email (email), INDEX idx_app_users_active (active), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql('ALTER TABLE sales_orders ADD created_by_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_sales_orders_created_by ON sales_orders (created_by_id)');
        $this->addSql('ALTER TABLE sales_orders ADD CONSTRAINT FK_SALES_ORDERS_CREATED_BY FOREIGN KEY (created_by_id) REFERENCES app_users (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sales_orders DROP FOREIGN KEY FK_SALES_ORDERS_CREATED_BY');
        $this->addSql('DROP INDEX idx_sales_orders_created_by ON sales_orders');
        $this->addSql('ALTER TABLE sales_orders DROP created_by_id');
        $this->addSql('DROP TABLE app_users');
    }
}
