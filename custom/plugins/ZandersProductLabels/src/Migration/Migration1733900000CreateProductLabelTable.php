<?php

declare(strict_types=1);

namespace ZandersProductLabels\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1733900000CreateProductLabelTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1733900000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `zanders_product_label` (
                `id` BINARY(16) NOT NULL,
                `name` VARCHAR(255) NOT NULL,
                `text` VARCHAR(255) NOT NULL,
                `bg_color` VARCHAR(32) NOT NULL DEFAULT "#991020",
                `text_color` VARCHAR(32) NOT NULL DEFAULT "#ffffff",
                `position` VARCHAR(32) NOT NULL DEFAULT "top-left",
                `shape` VARCHAR(32) NOT NULL DEFAULT "rounded",
                `priority` INT(11) NOT NULL DEFAULT 0,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}

