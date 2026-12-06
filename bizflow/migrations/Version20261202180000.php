<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Добавляет таблицу метаданных медиафайлов; существующие таблицы и данные не изменяются. */
final class Version20261202180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавление таблицы app_media для безопасного хранения изображений товаров';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE app_media (id INT AUTO_INCREMENT NOT NULL, storage_key VARCHAR(100) NOT NULL, thumbnail_storage_key VARCHAR(100) NOT NULL, original_name VARCHAR(255) NOT NULL, mime_type VARCHAR(100) NOT NULL, size INT UNSIGNED NOT NULL, checksum VARCHAR(64) NOT NULL, width INT NOT NULL, height INT NOT NULL, created_at DATETIME NOT NULL, uploaded_by_id INT DEFAULT NULL, product_id INT NOT NULL, UNIQUE INDEX uniq_app_media_storage_key (storage_key), UNIQUE INDEX uniq_app_media_thumbnail_key (thumbnail_storage_key), INDEX idx_app_media_product (product_id), INDEX idx_app_media_uploaded_by (uploaded_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql('ALTER TABLE app_media ADD CONSTRAINT FK_APP_MEDIA_UPLOADER FOREIGN KEY (uploaded_by_id) REFERENCES app_users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE app_media ADD CONSTRAINT FK_APP_MEDIA_PRODUCT FOREIGN KEY (product_id) REFERENCES app_products (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_media DROP FOREIGN KEY FK_APP_MEDIA_UPLOADER');
        $this->addSql('ALTER TABLE app_media DROP FOREIGN KEY FK_APP_MEDIA_PRODUCT');
        $this->addSql('DROP TABLE app_media');
    }
}
